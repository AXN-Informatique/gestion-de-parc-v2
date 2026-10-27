<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ElementsReseauArchivesListing;
use App\Http\Listings\Clients\ElementsReseauListing;
use App\Http\Requests\Admin\Clients\ElementReseauRequest;
use App\Models\Client;
use App\Models\ElementReseau;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des éléments réseau d'un client
 * (legacy `clt_element_reseau.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — comme le legacy l'imposait depuis la session.
 * Pas de suppression : la dépréciation passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`. Un élément archivé reste affiché sur les
 * demandes d'intervention qui le référencent (RT-4d).
 *
 * Aucun chiffrement manuel ici : le cast `encrypted` du modèle chiffre les
 * caractéristiques à l'assignation et les déchiffre à la lecture pour le support.
 *
 * Gap assumé par rapport au legacy : les blocs « Demandes d'intervention en
 * cours » et « Interventions réalisées » relèvent de la Phase 7 (domaine non
 * encore migré).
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

    public function create(Client $client): View
    {
        Gate::authorize('create', ElementReseau::class);

        return view('admin.clients.elements-reseau.create', [
            'client' => $client,
            'elementReseau' => new ElementReseau,
        ]);
    }

    public function store(Client $client, ElementReseauRequest $request): RedirectResponse
    {
        Gate::authorize('create', ElementReseau::class);

        $elementReseau = $client->elementsReseau()->create($request->validated());

        notify()->success('L’élément réseau a été créé.');

        return redirect()->route('admin.clients.elements-reseau.edit', [$client, $elementReseau]);
    }

    public function edit(Client $client, ElementReseau $elementReseau): View
    {
        Gate::authorize('update', $elementReseau);

        return view('admin.clients.elements-reseau.edit', [
            'client' => $client,
            'elementReseau' => $elementReseau,
        ]);
    }

    public function update(Client $client, ElementReseau $elementReseau, ElementReseauRequest $request): RedirectResponse
    {
        Gate::authorize('update', $elementReseau);

        $elementReseau->update($request->validated());

        notify()->success('L’élément réseau a été modifié.');

        return redirect()->route('admin.clients.elements-reseau.edit', [$client, $elementReseau]);
    }

    /**
     * Archivage d'un élément réseau : il disparaît des listes de saisie et de la
     * liste principale, sans être supprimé (soft delete).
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
}
