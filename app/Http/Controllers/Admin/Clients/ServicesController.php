<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ServicesArchivesListing;
use App\Http\Listings\Clients\ServicesListing;
use App\Http\Requests\Admin\Clients\ServiceRequest;
use App\Models\Client;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des services internes d'un client
 * (legacy `clt_service.php` / `clt_service_pop.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — comme le legacy l'imposait depuis la session.
 * Pas de suppression : la dépréciation passe par l'archivage (soft delete) et
 * non plus par un indicateur `actif`.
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

    public function create(Client $client): View
    {
        Gate::authorize('create', Service::class);

        return view('admin.clients.services.create', [
            'client' => $client,
            'service' => new Service,
        ]);
    }

    public function store(Client $client, ServiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', Service::class);

        $service = $client->services()->create($request->validated());

        notify()->success('Le service a été créé.');

        return redirect()->route('admin.clients.services.edit', [$client, $service]);
    }

    public function edit(Client $client, Service $service): View
    {
        Gate::authorize('update', $service);

        return view('admin.clients.services.edit', [
            'client' => $client,
            'service' => $service,
        ]);
    }

    public function update(Client $client, Service $service, ServiceRequest $request): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->update($request->validated());

        notify()->success('Le service a été modifié.');

        return redirect()->route('admin.clients.services.edit', [$client, $service]);
    }

    /**
     * Archivage d'un service : il disparaît des listes de saisie et de la liste
     * principale, sans être supprimé (soft delete).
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
}
