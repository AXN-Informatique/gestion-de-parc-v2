<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ObjetsCompteRendusArchivesListing;
use App\Http\Listings\Clients\ObjetsCompteRendusListing;
use App\Http\Requests\Admin\Clients\ObjetCompteRenduRequest;
use App\Models\Client;
use App\Models\ObjetCompteRendu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration du référentiel d'objets de compte-rendu d'un client
 * (legacy `clt_objets_compte_rendu.php`).
 *
 * Ressource imbriquée : client imposé par la route. Pas de suppression (comme le
 * legacy, et la FK `RESTRICT` d'`interventions` l'interdit pour un objet utilisé) :
 * archivage soft delete.
 */
class ObjetsCompteRendusController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', ObjetCompteRendu::class);

        $request->session()->put('objets-compte-rendu-qs', $request->query());

        $listing = app(ObjetsCompteRendusListing::class, ['client' => $client]);

        return view('admin.clients.objets-compte-rendu.list', $listing->viewData('objetsCompteRendu', [
            'client' => $client,
            'objetsCompteRenduArchives' => $client->objetsCompteRendu()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des objets de compte-rendu archivés du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', ObjetCompteRendu::class);

        $listing = app(ObjetsCompteRendusArchivesListing::class, ['client' => $client]);

        return view('admin.clients.objets-compte-rendu.archives', $listing->viewData('objetsCompteRendu', [
            'client' => $client,
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', ObjetCompteRendu::class);

        return view('admin.clients.objets-compte-rendu.create', [
            'client' => $client,
            'objetCompteRendu' => new ObjetCompteRendu,
        ]);
    }

    public function store(Client $client, ObjetCompteRenduRequest $request): RedirectResponse
    {
        Gate::authorize('create', ObjetCompteRendu::class);

        $objetCompteRendu = $client->objetsCompteRendu()->create($request->validated());

        notify()->success('L’objet de compte-rendu a été créé.');

        return to_route('admin.clients.objets-compte-rendu.edit', [$client, $objetCompteRendu]);
    }

    public function edit(Client $client, ObjetCompteRendu $objetCompteRendu): View
    {
        Gate::authorize('update', $objetCompteRendu);

        return view('admin.clients.objets-compte-rendu.edit', [
            'client' => $client,
            'objetCompteRendu' => $objetCompteRendu,
        ]);
    }

    public function update(
        Client $client,
        ObjetCompteRendu $objetCompteRendu,
        ObjetCompteRenduRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $objetCompteRendu);

        $objetCompteRendu->update($request->validated());

        notify()->success('L’objet de compte-rendu a été modifié.');

        return to_route('admin.clients.objets-compte-rendu.edit', [$client, $objetCompteRendu]);
    }

    /**
     * Archivage d'un objet de compte-rendu : retiré des listes de saisie et de la liste
     * principale (soft delete).
     */
    public function archive(Client $client, ObjetCompteRendu $objetCompteRendu): RedirectResponse
    {
        Gate::authorize('update', $objetCompteRendu);

        $objetCompteRendu->delete();

        notify()->success('L’objet de compte-rendu a été archivé.');

        return back();
    }

    public function restore(Client $client, ObjetCompteRendu $objetCompteRendu): RedirectResponse
    {
        Gate::authorize('update', $objetCompteRendu);

        $objetCompteRendu->restore();

        notify()->success('L’objet de compte-rendu a été restauré.');

        return back();
    }
}
