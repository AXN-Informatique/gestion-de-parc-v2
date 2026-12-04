<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\Clients\InterventionsListing;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Comptes-rendus d'intervention d'une demande, consultés depuis le portail client : **lecture seule**.
 * Le legacy réserve la saisie aux intervenants AXN (`$LogProfil == "ADM"`) : ni `create`/`store`, ni `update`, et InterventionPolicy répond `false` pour un `Client`. `commentaire_interne` (note AXN) n'est transmis à aucune vue.
 * Listing du back-office (App\Http\Listings\Clients\InterventionsListing), déjà scopé sur la demande parente, contrôlée par la policy.
 */
class InterventionsController
{
    use PortailClient;

    public function list(DemandeIntervention $demande, Request $request): View
    {
        $client = $this->clientConnecte();

        // L'habilitation porte sur la demande parente : c'est elle qui rattache
        // les comptes-rendus à un client.
        Gate::forUser($client)->authorize('view', $demande);
        Gate::forUser($client)->authorize('viewAny', Intervention::class);

        $request->session()->put('espace-client-interventions-qs', $request->query());

        $listing = app(InterventionsListing::class, ['demande' => $demande]);

        return view('espace-client.interventions.list', $listing->viewData('interventions', [
            'client' => $client,
            'demande' => $demande,
        ]));
    }

    public function show(DemandeIntervention $demande, Intervention $intervention): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $intervention);

        return view('espace-client.interventions.show', [
            'client' => $client,
            'demande' => $demande,
            'intervention' => $intervention,
            'fichiers' => $intervention->fichiersJoints(),
        ]);
    }
}
