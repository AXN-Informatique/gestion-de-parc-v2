<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ObjetsCompteRendusArchivesListing;
use App\Http\Listings\Clients\ObjetsCompteRendusListing;
use App\Http\Requests\Admin\Clients\ObjetCompteRenduRequest;
use App\Models\Client;
use App\Models\ObjetCompteRendu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration du référentiel d'objets de compte-rendu d'un client
 * (legacy `clt_objets_compte_rendu.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — le legacy forçait déjà `id_client_fk` au client de
 * session à la création.
 *
 * Pas de suppression : c'est exactement ce que propose le legacy (« pas de
 * suppression visible dans ce fichier »), et c'est aussi ce qu'impose la FK
 * `RESTRICT` posée par `interventions` — un objet déjà utilisé par un
 * compte-rendu ne doit pas disparaître sous lui. La dépréciation passe désormais
 * par l'archivage (soft delete) plutôt que par un indicateur `actif`.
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

        return redirect()->route('admin.clients.objets-compte-rendu.edit', [$client, $objetCompteRendu]);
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

        return redirect()->route('admin.clients.objets-compte-rendu.edit', [$client, $objetCompteRendu]);
    }

    /**
     * Archivage d'un objet de compte-rendu : il disparaît des listes de saisie
     * et de la liste principale, sans être supprimé (soft delete).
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
