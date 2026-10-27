<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\SitesArchivesListing;
use App\Http\Listings\Clients\SitesListing;
use App\Http\Requests\Admin\Clients\SiteRequest;
use App\Models\Client;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des sites (établissements) d'un client
 * (legacy `clt_site_pop.php`, popup ouverte depuis la fiche client).
 *
 * Ressource imbriquée : le client est toujours imposé par la route. La popup et
 * la resoumission automatique du formulaire parent du legacy disparaissent au
 * profit d'un écran dédié. Pas de suppression : la dépréciation passe par
 * l'archivage (soft delete) et non plus par un indicateur `actif`. Un site
 * archivé reste couvert par les contrats de maintenance qui le référencent
 * (RT-4d), il n'est simplement plus proposé à l'ajout.
 *
 * Rattrapage du 2026-09-22 (constat transverse n°3, `03-verification-fonctionnalites.md`) :
 * `synchroniserContratsMaintenance()` reprend le comportement de
 * `clt_site_pop.php`, qui rattache automatiquement tout site créé ou modifié à
 * l'ensemble des contrats de maintenance du client (`t90_17_site_cm`) — un
 * `INSERT` par contrat non encore lié, jamais de mise à jour d'un rattachement
 * déjà existant (donc jamais d'écrasement d'une durée de déplacement déjà
 * saisie via `Admin\Clients\ContratsMaintenanceController`). Reporté à tort
 * depuis la Phase 2 (les contrats n'existaient pas encore) puis oublié à la
 * Phase 8 malgré la note ci-dessus.
 */
class SitesController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', Site::class);

        $request->session()->put('clients-sites-qs', $request->query());

        $listing = app(SitesListing::class, ['client' => $client]);

        return view('admin.clients.sites.list', $listing->viewData('sites', [
            'client' => $client,
            'sitesArchives' => $client->sites()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des sites archivés du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', Site::class);

        $listing = app(SitesArchivesListing::class, ['client' => $client]);

        return view('admin.clients.sites.archives', $listing->viewData('sites', [
            'client' => $client,
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', Site::class);

        return view('admin.clients.sites.create', [
            'client' => $client,
            'site' => new Site,
        ]);
    }

    public function store(Client $client, SiteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Site::class);

        $site = $client->sites()->create($request->validated());

        $this->synchroniserContratsMaintenance($client, $site);

        notify()->success('Le site a été créé.');

        return redirect()->route('admin.clients.sites.edit', [$client, $site]);
    }

    public function edit(Client $client, Site $site): View
    {
        Gate::authorize('update', $site);

        return view('admin.clients.sites.edit', [
            'client' => $client,
            'site' => $site,
        ]);
    }

    public function update(Client $client, Site $site, SiteRequest $request): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->update($request->validated());

        $this->synchroniserContratsMaintenance($client, $site);

        notify()->success('Le site a été modifié.');

        return redirect()->route('admin.clients.sites.edit', [$client, $site]);
    }

    /**
     * Archivage d'un site : il disparaît des listes de saisie et de la liste
     * principale, sans être supprimé (soft delete).
     */
    public function archive(Client $client, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->delete();

        notify()->success('Le site a été archivé.');

        return back();
    }

    public function restore(Client $client, Site $site): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->restore();

        notify()->success('Le site a été restauré.');

        return back();
    }

    /**
     * Rattache ce site à tous les contrats de maintenance du client qui ne le
     * couvrent pas encore (legacy `clt_site_pop.php`, section « insertion du
     * nouveau site dans les CM », identique en création et en modification).
     *
     * `syncWithoutDetaching` : n'ajoute que les rattachements manquants, ne
     * détache jamais un contrat déjà couvert (le legacy ne supprime jamais une
     * ligne `t90_17_site_cm` depuis cet écran) et ne touche pas à la durée de
     * déplacement (`duree_deplacement_minutes`) d'un rattachement déjà en place
     * — seule une nouvelle ligne reçoit la valeur par défaut de la colonne (0),
     * à ajuster ensuite depuis la fiche du contrat si besoin.
     */
    private function synchroniserContratsMaintenance(Client $client, Site $site): void
    {
        $site->contratsMaintenance()->syncWithoutDetaching(
            $client->contratsMaintenance()->pluck('id'),
        );
    }
}
