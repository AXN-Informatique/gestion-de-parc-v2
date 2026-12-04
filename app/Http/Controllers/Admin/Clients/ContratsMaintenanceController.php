<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\ModeEnvoiCompteRendu;
use App\Http\Listings\Clients\ContratsMaintenanceListing;
use App\Http\Requests\Admin\Clients\ContratMaintenanceRequest;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\EtatContratMaintenance;
use App\Models\ModePaiement;
use App\Models\PeriodiciteContratMaintenance;
use App\Models\TypeContratMaintenance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des contrats de maintenance d'un client (legacy
 * `contrat_maintenance.php` ; le doublon orphelin `clt_contrat_maintenance.php` n'est pas repris).
 *
 * Ressource imbriquée : client imposé par la route. Ajout via la modale
 * App\Livewire\AjoutContratMaintenanceModal. Ni suppression ni activation : la fin de vie
 * passe par `etat_id` et `date_fin`.
 * **Aucun calcul de solde ici** : l'écran affiche en lecture seule l'historique
 * persisté par CalculSyntheseContratMaintenance.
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
            'etats' => EtatContratMaintenance::options(),
            'types' => TypeContratMaintenance::options(),
        ]));
    }

    public function edit(Client $client, ContratMaintenance $contrat): View
    {
        // Le paramètre doit s'appeler `$contrat` (slug de route `{contrat}`) : sinon le
        // binding implicite échoue silencieusement (modèle vide).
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

            // Sites actifs du client, plus ceux déjà rattachés au contrat même archivés
            // (RT-4d). Le legacy masquait ceux rattachés à un AUTRE contrat : non repris.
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

            // Suivi du solde en lecture seule, écrit par CalculSyntheseContratMaintenance ;
            // recalcul via le bouton « Recalculer le solde ».
            'historiquesSolde' => $contratMaintenance->historiquesSolde
                ->sortByDesc('mois')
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

        return to_route('admin.clients.contrats-maintenance.edit', [$client, $contratMaintenance]);
    }

    /**
     * Sites couverts par le contrat, avec leur durée de déplacement propre
     * (legacy `t90_17_site_cm`, en heures/minutes).
     *
     * Les ids reçus sont reconfrontés aux sites du client ; sans `sites` posté,
     * aucun changement n'est appliqué (pas de dissociation générale).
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

        // Le legacy ne détache jamais un site d'un contrat (UPDATE ou INSERT, jamais
        // DELETE, `clt_site_pop.php`) : `sync()` supprimait à tort des rattachements
        // historiques (12 cas d'autres clients). Décocher ne dissocie donc rien.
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
            'types' => TypeContratMaintenance::options($contratMaintenance->type_id),
            'etats' => EtatContratMaintenance::options($contratMaintenance->etat_id),
            'periodicites' => PeriodiciteContratMaintenance::options($contratMaintenance->periodicite_id),
            // Colonne `paiement_id` : modes de paiement, issus de la famille
            // legacy `type_facturation` que le legacy interrogeait vraiment.
            'paiements' => ModePaiement::options($contratMaintenance->paiement_id),
            'modesEnvoi' => ModeEnvoiCompteRendu::options(),
        ];
    }
}
