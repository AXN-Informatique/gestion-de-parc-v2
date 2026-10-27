<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\FamilleListe;
use App\Exports\PostesExport;
use App\Http\Listings\Clients\PostesArchivesListing;
use App\Http\Listings\Clients\PostesListing;
use App\Http\Requests\Admin\Clients\PosteRequest;
use App\Models\Carte;
use App\Models\Client;
use App\Models\Ecran;
use App\Models\Liste;
use App\Models\ModelePoste;
use App\Models\Peripherique;
use App\Models\Poste;
use App\Models\Processeur;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Administration des postes d'un client (legacy `clt_poste_lst.php` et
 * `clt_poste_frm.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, comme le
 * legacy l'imposait depuis la session. Pas de suppression : la dépréciation passe
 * par l'archivage (soft delete) et non plus par un indicateur `actif`. Un poste
 * archivé conserve tous ses composants rattachés, reste visible sur les demandes
 * d'intervention qui le référencent (RT-4d) et n'est plus proposé à la saisie.
 *
 * Comme `clt_poste_frm.php`, la fiche consolide sur un seul écran l'ensemble des
 * composants rattachés au poste (utilisateurs, écrans, cartes, périphériques,
 * protocoles). Les associations elles-mêmes sont traitées par des contrôleurs
 * dédiés, dont les formulaires sont inclus dans cette même page — là où le legacy
 * ouvrait sept popups distinctes.
 *
 * Les pivots poste ↔ imprimante et poste ↔ licence logicielle, reportés à
 * l'origine faute de tables cibles, sont désormais disponibles (Phases 4 et 5).
 *
 * Aucun chiffrement manuel ici : les casts `encrypted` du modèle chiffrent les
 * notes et le mot de passe BIOS à l'assignation, et les déchiffrent à la lecture
 * pour le support AXN.
 */
class PostesController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', Poste::class);

        $request->session()->put('clients-postes-qs', $request->query());

        $listing = app(PostesListing::class, ['client' => $client]);

        return view('admin.clients.postes.list', $listing->viewData('postes', [
            'client' => $client,
            'sites' => $this->sites($client, null),
            'services' => $this->services($client, null),
            'systemesExploitation' => Liste::optionsPour(FamilleListe::Os),
            'processeurs' => $this->referentiel(new Processeur, null),
            'postesArchives' => $client->postes()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des postes archivés du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', Poste::class);

        $listing = app(PostesArchivesListing::class, ['client' => $client]);

        return view('admin.clients.postes.archives', $listing->viewData('postes', [
            'client' => $client,
            'sites' => $this->sites($client, null),
            'services' => $this->services($client, null),
            'systemesExploitation' => Liste::optionsPour(FamilleListe::Os),
            'processeurs' => $this->referentiel(new Processeur, null),
        ]));
    }

    /**
     * Export tableur de la liste courante (legacy `clt_poste_extraction_csv.php`).
     *
     * Le listing est résolu exactement comme dans list() : il relit les mêmes
     * paramètres de recherche et de tri dans la requête HTTP, donc le fichier
     * produit correspond aux lignes affichées. Aucune requête SQL n'est reçue du
     * navigateur, contrairement au legacy.
     */
    public function export(Client $client): BinaryFileResponse
    {
        Gate::authorize('viewAny', Poste::class);

        $listing = app(PostesListing::class, ['client' => $client]);

        return Excel::download(
            new PostesExport($listing),
            'postes-'.Str::slug($client->raison_sociale).'.xlsx',
        );
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', Poste::class);

        $poste = new Poste;

        return view('admin.clients.postes.create', [
            'client' => $client,
            'poste' => $poste,
        ] + $this->optionsDeSaisie($client, $poste));
    }

    public function store(Client $client, PosteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Poste::class);

        $poste = $client->postes()->create($request->validated());

        notify()->success('Le poste a été créé.');

        return redirect()->route('admin.clients.postes.edit', [$client, $poste]);
    }

    public function edit(Client $client, Poste $poste): View
    {
        Gate::authorize('update', $poste);

        $poste->load([
            'modelePoste',
            'ecrans.marque',
            'cartes',
            'peripheriques.type',
            'peripheriques.marque',
            'utilisateurs.service',
            // Imprimantes déjà rattachées, archivées comprises : elles restent
            // cochées sur la fiche du poste (RT-4d), seule leur proposition à
            // l'ajout disparaît.
            'imprimantes' => fn ($query) => $query->withTrashed(),
            'logiciels.logiciel',
            'protocoles.protocole',
        ]);

        // Composants du référentiel déjà rattachés, archivés compris : ils
        // restent cochés sur la fiche du poste (RT-4d), seule leur proposition à
        // l'ajout disparaît.
        $idsEcrans = $poste->ecrans()->withTrashed()->pluck('ecrans.id')->all();
        $idsCartes = $poste->cartes()->withTrashed()->pluck('cartes.id')->all();
        $idsPeripheriques = $poste->peripheriques()->withTrashed()->pluck('peripheriques.id')->all();
        $idsClientsLogiciels = $poste->logiciels->modelKeys();

        // Utilisateurs déjà rattachés, archivés compris : ils restent cochés sur
        // la fiche du poste (RT-4d), seule leur proposition à l'ajout disparaît.
        $idsUtilisateurs = $poste->utilisateurs()->withTrashed()->pluck('utilisateurs.id')->all();

        return view('admin.clients.postes.edit', [
            'client' => $client,
            'poste' => $poste,

            // Catalogues d'association : items actifs, plus ceux déjà rattachés au
            // poste même s'ils ont été désactivés depuis (RT-4d).
            'utilisateursClient' => $client->utilisateurs()
                ->actifsOuCourant($idsUtilisateurs)
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get(),
            'idsUtilisateurs' => $idsUtilisateurs,

            'catalogueEcrans' => $this->catalogue(new Ecran, $idsEcrans, ['marque']),
            'idsEcrans' => $idsEcrans,

            'catalogueCartes' => $this->catalogue(new Carte, $idsCartes),
            'idsCartes' => $idsCartes,

            'cataloguePeripheriques' => $this->catalogue(new Peripherique, $idsPeripheriques, ['type', 'marque']),
            'idsPeripheriques' => $idsPeripheriques,

            // Imprimantes du client (pas un référentiel partagé, cf. Imprimante) :
            // actives, plus celles déjà rattachées même archivées depuis.
            'imprimantesClient' => $client->imprimantes()
                ->actifsOuCourant($poste->imprimantes->modelKeys())
                ->orderBy('nom')
                ->get(),
            'idsImprimantes' => $poste->imprimantes->modelKeys(),
            'idsImprimantesLocales' => $poste->imprimantes
                ->filter(fn ($imprimante): bool => (bool) $imprimante->pivot->est_locale)
                ->modelKeys(),

            // Licences logicielles du client (pas un référentiel partagé non plus,
            // cf. ClientLogiciel) : actives, plus celles déjà installées même
            // archivées depuis. ClientLogiciel n'ayant pas de libelleComplet(),
            // le libellé est composé ici pour le partial d'association.
            'catalogueClientsLogiciels' => $client->logiciels()
                ->actifsOuCourant($idsClientsLogiciels)
                ->with('logiciel')
                ->get()
                ->sortBy(fn ($clientLogiciel): string => (string) $clientLogiciel->logiciel?->nom)
                ->mapWithKeys(fn ($clientLogiciel): array => [
                    $clientLogiciel->id => $clientLogiciel->numero_serie !== null && $clientLogiciel->numero_serie !== ''
                        ? $clientLogiciel->logiciel?->nom.' — '.$clientLogiciel->numero_serie
                        : (string) $clientLogiciel->logiciel?->nom,
                ])
                ->all(),
            'idsClientsLogiciels' => $idsClientsLogiciels,

            'protocoles' => $poste->protocoles->sortBy(
                fn ($protocole): string => (string) $protocole->protocole?->libelle,
            )->values(),
        ] + $this->optionsDeSaisie($client, $poste));
    }

    public function update(Client $client, Poste $poste, PosteRequest $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        $poste->update($request->validated());

        notify()->success('Le poste a été modifié.');

        return redirect()->route('admin.clients.postes.edit', [$client, $poste]);
    }

    /**
     * Archivage d'un poste : il disparaît des listes de saisie et de la liste
     * principale, sans être supprimé (soft delete).
     */
    public function archive(Client $client, Poste $poste): RedirectResponse
    {
        Gate::authorize('update', $poste);

        $poste->delete();

        notify()->success('Le poste a été archivé.');

        return back();
    }

    public function restore(Client $client, Poste $poste): RedirectResponse
    {
        Gate::authorize('update', $poste);

        $poste->restore();

        notify()->success('Le poste a été restauré.');

        return back();
    }

    /**
     * Listes déroulantes du formulaire de fiche poste.
     *
     * @return array<string, array<int, string>>
     */
    private function optionsDeSaisie(Client $client, Poste $poste): array
    {
        return [
            'sites' => $this->sites($client, $poste->site_id),
            'services' => $this->services($client, $poste->service_id),
            'modelesPostes' => $this->referentiel(new ModelePoste, $poste->modele_poste_id, ['marque', 'typePoste']),
            'processeurs' => $this->referentiel(new Processeur, $poste->processeur_id),
            'typesMemoire' => Liste::optionsPour(FamilleListe::TypeMemoire, $poste->type_memoire_id),
            'systemesExploitation' => Liste::optionsPour(FamilleListe::Os, $poste->os_id),
        ];
    }

    /**
     * Sites du client proposés dans la liste déroulante : les sites actifs, plus
     * celui déjà enregistré sur la fiche même s'il a été archivé depuis (RT-4d).
     *
     * @return array<int, string>
     */
    private function sites(Client $client, ?int $siteCourantId): array
    {
        return $client->sites()
            ->actifsOuCourant($siteCourantId)
            ->orderBy('nom')
            ->pluck('nom', 'id')
            ->all();
    }

    /**
     * Services du client proposés dans la liste déroulante, même règle.
     *
     * @return array<int, string>
     */
    private function services(Client $client, ?int $serviceCourantId): array
    {
        return $client->services()
            ->actifsOuCourant($serviceCourantId)
            ->orderBy('nom')
            ->pluck('nom', 'id')
            ->all();
    }

    /**
     * Options d'une table du référentiel : items actifs, plus la valeur courante
     * même si elle est désactivée (RT-4d).
     *
     * @param  array<int, string>  $relations
     * @return array<int, string>
     */
    private function referentiel(Model $modele, ?int $idCourant, array $relations = []): array
    {
        return $modele->newQuery()
            ->actifsOuCourant($idCourant)
            ->with($relations)
            ->get()
            ->sortBy(fn (Model $item): string => $item->libelleComplet())
            ->mapWithKeys(fn (Model $item): array => [$item->getKey() => $item->libelleComplet()])
            ->all();
    }

    /**
     * Catalogue d'association : items actifs, plus ceux déjà rattachés au poste
     * même s'ils ont été archivés depuis (RT-4d, transposé à une liste de cases
     * à cocher plutôt qu'à une valeur unique).
     *
     * @param  array<int, int>  $idsSelectionnes
     * @param  array<int, string>  $relations
     * @return Collection<int, Model>
     */
    private function catalogue(Model $modele, array $idsSelectionnes, array $relations = []): Collection
    {
        return $modele->newQuery()
            ->actifsOuCourant($idsSelectionnes)
            ->with($relations)
            ->get()
            ->sortBy(fn (Model $item): string => $item->libelleComplet())
            ->values();
    }
}
