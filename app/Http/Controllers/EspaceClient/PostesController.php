<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Exports\PostesExport;
use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\PostesListing;
use App\Http\Requests\EspaceClient\PosteNotesRequest;
use App\Models\Poste;
use App\Models\SystemeExploitation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Postes du client connecté (legacy `clt_poste_lst.php` et `clt_poste_frm.php` côté client), pendant de Admin\Clients\PostesController.
 * Pas de `{client}` dans les URL (garde `client`) ; appartenance vérifiée par PostePolicy via `Gate::forUser()` (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 * Consultation, et une seule modification : « Détails / Chronologie » (`notes`), par un administrateur client. Le reste, composants rattachés compris, est en lecture seule ; les autres champs sont absents de PosteNotesRequest donc ignorés même sur POST forgé.
 * Ni création, ni copie (`clt_copy_poste_frm.php` est niveau 1 en legacy), ni archivage.
 * Le mot de passe BIOS n'est jamais transmis aux vues (donnée AXN, déjà dans `$hidden`).
 */
class PostesController
{
    use PortailClient;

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
            'systemesExploitation' => SystemeExploitation::options(),
            // Le lien d'export n'apparaît que pour l'administrateur client,
            // exactement comme le legacy (`if ($Log_ClientADM != 0)`).
            'peutExporter' => $this->estAdministrateurClient(),
        ]));
    }

    /**
     * Fiche d'un poste, en consultation (legacy `clt_poste_frm.php`).
     * Mêmes relations que la fiche AXN, sans catalogues d'association (pas de formulaire d'association côté portail).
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
     * Enregistrement du seul champ modifiable côté client : « Détails / Chronologie » (`notes`).
     * PosteNotesRequest ne déclare aucune autre règle : `validated()` ne contient que `notes`.
     */
    public function update(Poste $poste, PosteNotesRequest $request): RedirectResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $poste);

        $poste->update($request->validated());

        notify()->success('Les détails du poste ont été enregistrés.');

        return to_route('espace-client.postes.show', $poste);
    }

    /**
     * Export tableur de la liste courante (legacy `clt_poste_extraction_csv.php`, lien réservé aux administrateurs clients).
     * Listing résolu comme dans list() (mêmes recherche et tri) ; classe d'export du back-office, générique.
     */
    public function export(): BinaryFileResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', Poste::class);

        // Restriction propre au portail (legacy : lien affiché si `$Log_ClientADM != 0`) : elle dépend du profil
        // de la session, que la policy liée au modèle ne reçoit pas, d'où ce contrôle explicite (comme `valider`/`refuser`).
        abort_unless($this->estAdministrateurClient(), 403);

        $listing = app(PostesListing::class, ['client' => $client]);

        return Excel::download(
            new PostesExport($listing),
            'postes-'.Str::slug($client->raison_sociale).'.xlsx',
        );
    }
}
