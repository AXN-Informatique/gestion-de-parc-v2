<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\PostesExport;
use App\Http\Listings\Clients\PostesArchivesListing;
use App\Http\Listings\Clients\PostesListing;
use App\Http\Requests\Admin\Clients\PosteRequest;
use App\Models\Carte;
use App\Models\Client;
use App\Models\Ecran;
use App\Models\ModelePoste;
use App\Models\Peripherique;
use App\Models\Poste;
use App\Models\Processeur;
use App\Models\Protocole;
use App\Models\SystemeExploitation;
use App\Models\TypeMemoire;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Administration des postes d'un client (legacy `clt_poste_lst.php`, `clt_poste_frm.php`).
 *
 * Ressource imbriquée : client imposé par la route. Pas de suppression : archivage
 * soft delete ; un poste archivé garde ses composants, reste visible sur les demandes
 * qui le référencent (RT-4d) et n'est plus proposé. La fiche consolide tous les
 * composants (utilisateurs, écrans, cartes, périphériques, protocoles, imprimantes,
 * licences) via des contrôleurs dédiés, là où le legacy ouvrait sept popups.
 * Les casts `encrypted` gèrent notes et mot de passe BIOS.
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
            'systemesExploitation' => SystemeExploitation::options(),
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
            'systemesExploitation' => SystemeExploitation::options(),
            'processeurs' => $this->referentiel(new Processeur, null),
        ]));
    }

    /**
     * Export tableur de la liste courante (legacy `clt_poste_extraction_csv.php`).
     * Le listing est résolu comme dans list() (mêmes paramètres relus dans la requête),
     * aucun SQL n'est reçu du navigateur.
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

        return to_route('admin.clients.postes.edit', [$client, $poste]);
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

            // Licences actives du client, plus celles déjà installées même archivées.
            // ClientLogiciel n'a pas de libelleComplet() : libellé composé ici.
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

            'protocoleOptions' => Protocole::options(),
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

        return to_route('admin.clients.postes.edit', [$client, $poste]);
    }

    /**
     * Archivage d'un poste : retiré des listes de saisie et de la liste principale
     * (soft delete).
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
            'typesMemoire' => TypeMemoire::options($poste->type_memoire_id),
            'systemesExploitation' => SystemeExploitation::options($poste->os_id),
        ];
    }

    /**
     * Sites actifs du client, plus celui déjà enregistré même archivé (RT-4d).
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
     * Options d'une table du référentiel : actives, plus la valeur courante même
     * désactivée (RT-4d).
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
     * même archivés (RT-4d).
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
