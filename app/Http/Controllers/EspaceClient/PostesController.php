<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Enums\FamilleListe;
use App\Exports\PostesExport;
use App\Http\Listings\EspaceClient\PostesListing;
use App\Http\Requests\EspaceClient\PosteNotesRequest;
use App\Models\Client;
use App\Models\Liste;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Postes du client connecté — portail self-service (legacy `clt_poste_lst.php` et
 * `clt_poste_frm.php` vus depuis un compte client).
 *
 * Pendant client de Admin\Clients\PostesController, dont il reprend le patron.
 * Trois différences structurantes :
 *
 *  1. **Pas de `{client}` dans les URL.** Le client est celui du garde `client`,
 *     jamais un paramètre. Les postes restent résolus par binding implicite,
 *     l'appartenance étant vérifiée par PostePolicy — d'où l'usage systématique
 *     de `Gate::forUser()` : `Gate::authorize()` résoudrait l'utilisateur du
 *     garde par défaut (`web`), vide sur le portail.
 *
 *  2. **Consultation, et une seule modification.** De tous les champs de la fiche
 *     legacy, un seul est saisissable par un client, et seulement par un
 *     administrateur client : « Détails / Chronologie » (`notes`). Tout le reste
 *     est en lecture seule, y compris les composants rattachés (écrans, cartes,
 *     périphériques, protocoles, logiciels, utilisateurs) : le legacy ne
 *     proposait l'icône de modification qu'aux intervenants AXN. Les champs non
 *     saisissables ne sont pas seulement masqués, ils sont absents de
 *     PosteNotesRequest et donc ignorés même sur un POST forgé.
 *
 *  3. **Ni création, ni copie, ni archivage.** `clt_copy_poste_frm.php` est
 *     explicitement niveau 1 dans le legacy, et l'archivage remplace la
 *     désactivation, elle aussi réservée à AXN. Ces actions n'existent pas ici.
 *
 * Le mot de passe BIOS n'est jamais transmis aux vues du portail : c'est une
 * donnée d'exploitation AXN, que le modèle place déjà dans `$hidden`.
 */
class PostesController
{
    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', Poste::class);

        $request->session()->put('espace-client-postes-qs', $request->query());

        $listing = app(PostesListing::class, ['client' => $client]);

        return view('espace-client.postes.list', $listing->viewData('postes', [
            'client' => $client,
            'sites' => $client->sites()->actifs()->orderBy('nom')->pluck('nom', 'id')->all(),
            'services' => $client->services()->actifs()->orderBy('nom')->pluck('nom', 'id')->all(),
            'systemesExploitation' => Liste::optionsPour(FamilleListe::Os),
            // Le lien d'export n'apparaît que pour l'administrateur client,
            // exactement comme le legacy (`if ($Log_ClientADM != 0)`).
            'peutExporter' => $this->estAdministrateurClient(),
        ]));
    }

    /**
     * Fiche d'un poste, en consultation (legacy `clt_poste_frm.php`).
     *
     * Mêmes relations que la fiche AXN, aux catalogues d'association près : il n'y
     * a pas de formulaire d'association côté portail, donc pas de catalogue à
     * charger — seulement les composants réellement rattachés.
     */
    public function show(Poste $poste): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $poste);

        $poste->load([
            'site',
            'service',
            'os',
            'typeMemoire',
            'processeur',
            'modelePoste.marque',
            'modelePoste.typePoste',
            'ecrans.marque',
            'cartes',
            'peripheriques.type',
            'peripheriques.marque',
            'utilisateurs.service',
            // Composants déjà rattachés, archivés compris : ils restent sur la
            // fiche du poste (RT-4d), seule leur proposition à l'ajout disparaît.
            'imprimantes' => fn ($query) => $query->withTrashed(),
            'logiciels' => fn ($query) => $query->withTrashed(),
            'logiciels.logiciel',
            'protocoles.protocole',
        ]);

        return view('espace-client.postes.show', [
            'client' => $client,
            'poste' => $poste,
            'protocoles' => $poste->protocoles->sortBy(
                fn ($protocole): string => (string) $protocole->protocole?->libelle,
            )->values(),
            // Seul champ modifiable côté client, et seulement par un
            // administrateur client (PostePolicy::update()).
            'peutModifierNotes' => Gate::forUser($client)->allows('update', $poste),
            'demandesInterventions' => $poste->demandesInterventions()
                ->with('etat')
                ->withCount('interventions')
                ->orderByDesc('date_demande')
                ->orderByDesc('numero_ticket_client')
                ->get(),
        ]);
    }

    /**
     * Enregistrement du seul champ modifiable côté client : « Détails /
     * Chronologie » (`notes`).
     *
     * PosteNotesRequest ne déclare aucune autre règle : `validated()` ne peut donc
     * contenir que `notes`, quel que soit le contenu du POST.
     */
    public function update(Poste $poste, PosteNotesRequest $request): RedirectResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $poste);

        $poste->update($request->validated());

        notify()->success('Les détails du poste ont été enregistrés.');

        return redirect()->route('espace-client.postes.show', $poste);
    }

    /**
     * Export tableur de la liste courante (legacy `clt_poste_extraction_csv.php`,
     * dont le lien n'était affiché qu'aux administrateurs clients).
     *
     * Le listing est résolu exactement comme dans list() : mêmes paramètres de
     * recherche et de tri, donc le fichier produit correspond aux lignes
     * affichées. La classe d'export est celle du back-office, déjà générique
     * (elle ne dépend que de la requête du listing).
     */
    public function export(): BinaryFileResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', Poste::class);

        // Restriction propre au portail, en plus de l'accès à l'écran : le legacy
        // n'affichait le lien d'export que si `$Log_ClientADM != 0`. Ce n'est pas
        // une capacité de la policy — elle dépend du profil porté par la session,
        // qu'une policy liée au modèle ne reçoit pas — d'où le contrôle explicite
        // ici, comme pour `valider`/`refuser` au Lot 1.
        abort_unless($this->estAdministrateurClient(), 403);

        $listing = app(PostesListing::class, ['client' => $client]);

        return Excel::download(
            new PostesExport($listing),
            'postes-'.Str::slug($client->raison_sociale).'.xlsx',
        );
    }

    /**
     * Client authentifié sur le garde `client`.
     *
     * Le groupe de middlewares `axn-auth-client` garantit sa présence ; le
     * `abort_unless` n'est qu'un garde-fou de typage.
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }

    /**
     * Profil du compte connecté : le garde `client` porte l'entreprise, la session
     * porte lequel de ses deux comptes a servi (cf. LoginRequest).
     */
    private function estAdministrateurClient(): bool
    {
        return session('espace_client.est_administrateur') === true;
    }
}
