<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ServicesArchivesListing;
use App\Http\Listings\Clients\ServicesListing;
use App\Http\Requests\Admin\Clients\ServiceRequest;
use App\Models\Client;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des services internes d'un client
 * (legacy `clt_service.php` / `clt_service_pop.php`).
 *
 * Ressource imbriquée : client imposé par la route. Pas de suppression : archivage
 * soft delete. Création et modification en modale depuis la liste.
 */
class ServicesController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', Service::class);

        $request->session()->put('clients-services-qs', $request->query());

        $listing = app(ServicesListing::class, ['client' => $client]);

        return view('admin.clients.services.list', $listing->viewData('services', [
            'client' => $client,
            // Instance vierge pour la modale de création.
            'service' => new Service,
            'servicesArchives' => $client->services()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des services internes archivés du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', Service::class);

        $listing = app(ServicesArchivesListing::class, ['client' => $client]);

        return view('admin.clients.services.archives', $listing->viewData('services', [
            'client' => $client,
        ]));
    }

    public function store(Client $client, ServiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        $service = $client->services()->create($request->validated());

        notify()->success('Le service a été créé.');

        return $this->retourListe($client);
    }

    public function update(Client $client, Service $service, ServiceRequest $request): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->update($request->validated());

        notify()->success('Le service a été modifié.');

        return $this->retourListe($client);
    }

    /**
     * Archivage d'un service : retiré des listes de saisie et de la liste principale
     * (soft delete).
     */
    public function archive(Client $client, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->delete();

        notify()->success('Le service a été archivé.');

        return back();
    }

    public function restore(Client $client, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->restore();

        notify()->success('Le service a été restauré.');

        return back();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(Client $client): RedirectResponse
    {
        return to_route(
            'admin.clients.services.list',
            array_merge(['client' => $client], session('clients-services-qs', [])),
        );
    }
}
