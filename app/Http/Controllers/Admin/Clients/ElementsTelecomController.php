<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ElementsTelecomArchivesListing;
use App\Http\Listings\Clients\ElementsTelecomListing;
use App\Http\Requests\Admin\Clients\ElementTelecomRequest;
use App\Models\Client;
use App\Models\ElementTelecom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des éléments télécom d'un client
 * (legacy `clt_element_telecom.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — comme le legacy l'imposait depuis la session.
 * Pas de suppression : la dépréciation passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`. Un élément archivé reste affiché sur les
 * demandes d'intervention qui le référencent (RT-4d).
 *
 * La plus simple des trois entités du matériel spécifique client : aucun champ
 * chiffré, aucun lien vers les demandes d'intervention côté legacy.
 */
class ElementsTelecomController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', ElementTelecom::class);

        $request->session()->put('clients-elements-telecom-qs', $request->query());

        $listing = app(ElementsTelecomListing::class, ['client' => $client]);

        return view('admin.clients.elements-telecom.list', $listing->viewData('elementsTelecom', [
            'client' => $client,
            'elementsTelecomArchives' => $client->elementsTelecom()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des éléments télécom archivés du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', ElementTelecom::class);

        $listing = app(ElementsTelecomArchivesListing::class, ['client' => $client]);

        return view('admin.clients.elements-telecom.archives', $listing->viewData('elementsTelecom', [
            'client' => $client,
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', ElementTelecom::class);

        return view('admin.clients.elements-telecom.create', [
            'client' => $client,
            'elementTelecom' => new ElementTelecom,
        ]);
    }

    public function store(Client $client, ElementTelecomRequest $request): RedirectResponse
    {
        Gate::authorize('create', ElementTelecom::class);

        $elementTelecom = $client->elementsTelecom()->create($request->validated());

        notify()->success('L’élément télécom a été créé.');

        return redirect()->route('admin.clients.elements-telecom.edit', [$client, $elementTelecom]);
    }

    public function edit(Client $client, ElementTelecom $elementTelecom): View
    {
        Gate::authorize('update', $elementTelecom);

        return view('admin.clients.elements-telecom.edit', [
            'client' => $client,
            'elementTelecom' => $elementTelecom,
        ]);
    }

    public function update(Client $client, ElementTelecom $elementTelecom, ElementTelecomRequest $request): RedirectResponse
    {
        Gate::authorize('update', $elementTelecom);

        $elementTelecom->update($request->validated());

        notify()->success('L’élément télécom a été modifié.');

        return redirect()->route('admin.clients.elements-telecom.edit', [$client, $elementTelecom]);
    }

    /**
     * Archivage d'un élément télécom : il disparaît des listes de saisie et de la
     * liste principale, sans être supprimé (soft delete).
     */
    public function archive(Client $client, ElementTelecom $elementTelecom): RedirectResponse
    {
        Gate::authorize('update', $elementTelecom);

        $elementTelecom->delete();

        notify()->success('L’élément télécom a été archivé.');

        return back();
    }

    public function restore(Client $client, ElementTelecom $elementTelecom): RedirectResponse
    {
        Gate::authorize('update', $elementTelecom);

        $elementTelecom->restore();

        notify()->success('L’élément télécom a été restauré.');

        return back();
    }
}
