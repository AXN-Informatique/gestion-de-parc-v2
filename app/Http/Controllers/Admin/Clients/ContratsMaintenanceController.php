<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\FamilleListe;
use App\Enums\ModeEnvoiCompteRendu;
use App\Http\Listings\Clients\ContratsMaintenanceListing;
use App\Http\Requests\Admin\Clients\ContratMaintenanceRequest;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Liste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des contrats de maintenance d'un client (legacy
 * `contrat_maintenance.php`, et son doublon inachevé `clt_contrat_maintenance.php`
 * qui n'est pas repris — code orphelin, dates et durées y étaient enregistrées
 * dans un format incompatible avec le reste de l'application).
 *
 * Ressource imbriquée : le client est imposé par la route, là où le legacy le
 * faisait choisir dans une liste déroulante globale.
 *
 * Ni suppression ni activation/désactivation : le legacy n'a jamais eu l'une ni
 * l'autre sur un contrat, la fin de vie passe par `etat_id` et `date_fin`.
 *
 * **Aucun calcul de solde ici.** L'écran de modification affiche l'historique
 * mensuel déjà persisté par le service de calcul de synthèse
 * (App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance), en
 * lecture seule ; rien n'est recalculé à l'affichage, contrairement au legacy
 * où une simple consultation de PDF réécrivait tout l'historique du contrat.
 */
class ContratsMaintenanceController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', ContratMaintenance::class);

        $request->session()->put('clients-contrats-maintenance-qs', $request->query());

        $listing = app(ContratsMaintenanceListing::class, ['client' => $client]);

        return view('admin.clients.contrats-maintenance.list', $listing->viewData('contratsMaintenance', [
            'client' => $client,
            'etats' => Liste::optionsPour(FamilleListe::EtatContratMaintenance),
            'types' => Liste::optionsPour(FamilleListe::TypeContratMaintenance),
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', ContratMaintenance::class);

        $contratMaintenance = new ContratMaintenance;

        return view('admin.clients.contrats-maintenance.create', [
            'client' => $client,
            'contratMaintenance' => $contratMaintenance,
        ] + $this->optionsDeSaisie($contratMaintenance));
    }

    public function store(Client $client, ContratMaintenanceRequest $request): RedirectResponse
    {
        Gate::authorize('create', ContratMaintenance::class);

        $contratMaintenance = $client->contratsMaintenance()->create($request->validated());

        notify()->success('Le contrat de maintenance a été créé.');

        return redirect()->route('admin.clients.contrats-maintenance.edit', [$client, $contratMaintenance]);
    }

    public function edit(Client $client, ContratMaintenance $contrat): View
    {
        // Le paramètre doit s'appeler `$contrat`, pas `$contratMaintenance` : le
        // slug de route est `{contrat}` (cf. routes/web/admin/clients.php), et la
        // résolution implicite de Laravel par correspondance de nom échoue
        // silencieusement sur un nom différent (modèle vide, id null) plutôt que
        // de retomber sur une correspondance par type — vérifié empiriquement.
        $contratMaintenance = $contrat;

        Gate::authorize('update', $contratMaintenance);

        // Sites chargés corbeille comprise : un site archivé reste couvert par le
        // contrat et reste affiché sur sa fiche (RT-4d).
        $contratMaintenance->load([
            'sites' => fn ($query) => $query->withTrashed(),
            'historiquesSolde',
        ]);

        return view('admin.clients.contrats-maintenance.edit', [
            'client' => $client,
            'contratMaintenance' => $contratMaintenance,

            // Sites couverts : les sites actifs du client, plus ceux déjà
            // rattachés au contrat même archivés depuis (RT-4d). Le legacy
            // n'affichait que les sites actifs, et masquait ceux déjà rattachés à
            // un AUTRE contrat — restriction non reprise : elle empêchait de voir
            // une couverture existante sans expliquer pourquoi.
            'sitesClient' => $client->sites()
                ->actifsOuCourant($contratMaintenance->sites->modelKeys())
                ->orderBy('nom')
                ->get(),
            'idsSites' => $contratMaintenance->sites->modelKeys(),
            'dureesDeplacement' => $contratMaintenance->sites
                ->mapWithKeys(fn ($site): array => [
                    $site->id => (int) $site->pivot->duree_deplacement_minutes,
                ])
                ->all(),

            // Historique de solde en lecture seule (aperçu des 12 derniers mois) :
            // ces lignes sont écrites par CalculSyntheseContratMaintenance, jamais
            // par cet écran. Le recalcul se fait depuis la page de suivi dédiée
            // (admin.clients.contrats-maintenance.synthese).
            'historiquesSolde' => $contratMaintenance->historiquesSolde
                ->sortByDesc('mois')
                ->take(12)
                ->values(),
        ] + $this->optionsDeSaisie($contratMaintenance));
    }

    public function update(
        Client $client,
        ContratMaintenance $contrat,
        ContratMaintenanceRequest $request,
    ): RedirectResponse {
        // Cf. commentaire de edit() : le paramètre doit s'appeler `$contrat`.
        $contratMaintenance = $contrat;

        Gate::authorize('update', $contratMaintenance);

        $donnees = $request->validated();

        $contratMaintenance->update(
            collect($donnees)->except(['sites', 'durees_deplacement'])->all(),
        );

        $this->synchroniserSites($client, $contratMaintenance, $request);

        notify()->success('Le contrat de maintenance a été modifié.');

        return redirect()->route('admin.clients.contrats-maintenance.edit', [$client, $contratMaintenance]);
    }

    /**
     * Sites couverts par le contrat, avec leur durée de déplacement propre
     * (legacy `t90_17_site_cm`, saisie en heures/minutes sur le même écran).
     *
     * Les ids reçus sont reconfrontés aux sites du client avant synchronisation :
     * la règle de validation les contrôle déjà, cette seconde passe ferme le cas
     * où le bloc serait absent du formulaire (pas de `sites` posté = aucun
     * changement demandé, plutôt qu'une dissociation de tous les sites).
     */
    private function synchroniserSites(
        Client $client,
        ContratMaintenance $contratMaintenance,
        ContratMaintenanceRequest $request,
    ): void {
        if (! $request->has('sites_soumis')) {
            return;
        }

        // Les sites archivés ne sont plus proposés à l'ajout, mais ceux déjà
        // couverts par le contrat restent conservés s'ils sont resoumis (RT-4d).
        $idsCoches = $client->sites()
            ->actifsOuCourant($contratMaintenance->sites()->withTrashed()->pluck('sites.id')->all())
            ->whereKey($request->array('sites'))
            ->pluck('id')
            ->all();

        $durees = $request->array('durees_deplacement');

        // Le legacy n'a jamais détaché un rattachement site ↔ contrat depuis
        // cet écran (UPDATE si la ligne existe, INSERT sinon, jamais DELETE —
        // `clt_site_pop.php`) : `sync()` le faisait à tort, y compris pour des
        // sites d'un AUTRE client rattachés historiquement (12 cas connus,
        // supprimés silencieusement dès le premier enregistrement). Décacher
        // un site dans ce formulaire ne dissocie donc plus rien, fidèlement.
        $contratMaintenance->sites()->syncWithoutDetaching(array_combine(
            $idsCoches,
            array_map(
                fn (int $id): array => [
                    'duree_deplacement_minutes' => max(0, (int) ($durees[$id] ?? 0)),
                ],
                $idsCoches,
            ),
        ));
    }

    /**
     * Listes déroulantes du formulaire de contrat.
     *
     * @return array<string, array<int|string, string>>
     */
    private function optionsDeSaisie(ContratMaintenance $contratMaintenance): array
    {
        return [
            'types' => Liste::optionsPour(FamilleListe::TypeContratMaintenance, $contratMaintenance->type_id),
            'etats' => Liste::optionsPour(FamilleListe::EtatContratMaintenance, $contratMaintenance->etat_id),
            'periodicites' => Liste::optionsPour(FamilleListe::PeriodeContratMaintenance, $contratMaintenance->periodicite_id),
            // Colonne `paiement_id`, mais famille `type_facturation` : le nom de
            // colonne est celui réservé par FamilleListe::references(), la
            // famille référencée est celle que le legacy interrogeait vraiment.
            'paiements' => Liste::optionsPour(FamilleListe::TypeFacturation, $contratMaintenance->paiement_id),
            'modesEnvoi' => ModeEnvoiCompteRendu::options(),
        ];
    }
}
