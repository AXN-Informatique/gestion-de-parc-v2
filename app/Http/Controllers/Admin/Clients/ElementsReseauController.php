<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ElementsReseauArchivesListing;
use App\Http\Listings\Clients\ElementsReseauListing;
use App\Http\Requests\Admin\Clients\ElementReseauRequest;
use App\Models\Client;
use App\Models\ElementReseau;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des éléments réseau d'un client
 * (legacy `clt_element_reseau.php`).
 *
 * Ressource imbriquée : client imposé par la route. Pas de suppression : archivage
 * soft delete ; un élément archivé reste affiché sur les demandes qui le référencent
 * (RT-4d). Création et modification en modale. Le cast `encrypted` gère les
 * caractéristiques. Gap legacy : blocs « Demandes en cours » et « Interventions
 * réalisées » relèvent de la Phase 7.
 */
class ElementsReseauController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', ElementReseau::class);

        $request->session()->put('clients-elements-reseau-qs', $request->query());

        $listing = app(ElementsReseauListing::class, ['client' => $client]);

        return view('admin.clients.elements-reseau.list', $listing->viewData('elementsReseau', [
            'client' => $client,
            // Instance vierge pour la modale de création.
            'elementReseau' => new ElementReseau,
            'elementsReseauArchives' => $client->elementsReseau()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des éléments réseau archivés du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', ElementReseau::class);

        $listing = app(ElementsReseauArchivesListing::class, ['client' => $client]);

        return view('admin.clients.elements-reseau.archives', $listing->viewData('elementsReseau', [
            'client' => $client,
        ]));
    }

    public function store(Client $client, ElementReseauRequest $request): RedirectResponse
    {
        Gate::authorize('create', ElementReseau::class);

        $client->elementsReseau()->create($request->validated());

        notify()->success('L’élément réseau a été créé.');

        return $this->retourListe($client);
    }

    public function update(Client $client, ElementReseau $elementReseau, ElementReseauRequest $request): RedirectResponse
    {
        Gate::authorize('update', $elementReseau);

        $elementReseau->update($request->validated());

        notify()->success('L’élément réseau a été modifié.');

        return $this->retourListe($client);
    }

    /**
     * Archivage d'un élément réseau : retiré des listes de saisie et de la liste principale
     * (soft delete).
     */
    public function archive(Client $client, ElementReseau $elementReseau): RedirectResponse
    {
        Gate::authorize('update', $elementReseau);

        $elementReseau->delete();

        notify()->success('L’élément réseau a été archivé.');

        return back();
    }

    public function restore(Client $client, ElementReseau $elementReseau): RedirectResponse
    {
        Gate::authorize('update', $elementReseau);

        $elementReseau->restore();

        notify()->success('L’élément réseau a été restauré.');

        return back();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(Client $client): RedirectResponse
    {
        return to_route(
            'admin.clients.elements-reseau.list',
            array_merge(['client' => $client], session('clients-elements-reseau-qs', [])),
        );
    }
}
