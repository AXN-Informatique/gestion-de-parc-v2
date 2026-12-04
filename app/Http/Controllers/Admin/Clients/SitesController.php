<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\SitesArchivesListing;
use App\Http\Listings\Clients\SitesListing;
use App\Http\Requests\Admin\Clients\SiteRequest;
use App\Models\Client;
use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des sites (établissements) d'un client
 * (legacy `clt_site_pop.php`).
 *
 * Ressource imbriquée : client imposé par la route. Création et modification en modale.
 * Pas de suppression : archivage soft delete ; un site archivé reste couvert par les
 * contrats qui le référencent (RT-4d).
 * `synchroniserContratsMaintenance()` reprend `clt_site_pop.php` : tout site créé ou
 * modifié est rattaché à tous les contrats du client (`t90_17_site_cm`), sans jamais
 * écraser une durée de déplacement existante.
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
            // Instance vierge pour la modale de création.
            'site' => new Site,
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

    public function store(Client $client, SiteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Site::class);

        $site = $client->sites()->create($request->validated());

        $this->synchroniserContratsMaintenance($client, $site);

        notify()->success('Le site a été créé.');

        return $this->retourListe($client);
    }

    public function update(Client $client, Site $site, SiteRequest $request): RedirectResponse
    {
        Gate::authorize('update', $site);

        $site->update($request->validated());

        $this->synchroniserContratsMaintenance($client, $site);

        notify()->success('Le site a été modifié.');

        return $this->retourListe($client);
    }

    /**
     * Archivage d'un site : retiré des listes de saisie et de la liste principale
     * (soft delete).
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
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(Client $client): RedirectResponse
    {
        return to_route(
            'admin.clients.sites.list',
            array_merge(['client' => $client], session('clients-sites-qs', [])),
        );
    }

    /**
     * Rattache ce site aux contrats de maintenance du client qui ne le couvrent pas
     * encore (legacy `clt_site_pop.php`, « insertion du nouveau site dans les CM »).
     *
     * `syncWithoutDetaching` : n'ajoute que les rattachements manquants, ne détache
     * rien et ne touche pas à `duree_deplacement_minutes` (nouvelle ligne : 0 par
     * défaut, à ajuster sur la fiche du contrat).
     */
    private function synchroniserContratsMaintenance(Client $client, Site $site): void
    {
        $site->contratsMaintenance()->syncWithoutDetaching(
            $client->contratsMaintenance()->pluck('id'),
        );
    }
}
