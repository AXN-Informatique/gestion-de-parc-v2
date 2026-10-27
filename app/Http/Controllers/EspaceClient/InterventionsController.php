<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Listings\Clients\InterventionsListing;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Comptes-rendus d'intervention d'une demande, consultés depuis le portail
 * client — **lecture seule**.
 *
 * Le legacy réservait déjà la saisie d'un compte-rendu aux intervenants AXN
 * (`$LogProfil == "ADM"`) : il n'y a donc ni `create`, ni `store`, ni `update`
 * ici, et InterventionPolicy répond `false` à ces deux capacités pour un
 * `Client`. Le champ `commentaire_interne` — note interne AXN — n'est transmis à
 * aucune des deux vues.
 *
 * Le listing est celui du back-office
 * (App\Http\Listings\Clients\InterventionsListing) : il est déjà scopé sur la
 * demande parente et n'expose aucun champ interne, la demande étant elle-même
 * contrôlée par la policy avant d'arriver jusqu'ici.
 */
class InterventionsController
{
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

    /**
     * Client authentifié sur le garde `client` (cf. le docblock de
     * DemandesInterventionsController).
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }
}
