<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\DemandesInterventionsArchivesListing;
use App\Http\Listings\Clients\DemandesInterventionsListing;
use App\Http\Requests\Admin\Clients\DemandeInterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\EtatTache;
use App\Services\DemandesInterventions\ListesDemandeIntervention;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Demandes d'intervention (« tâches ») d'un client, legacy `clt_tache.php`.
 *
 * Ressource imbriquée : client imposé par la route. Pas de suppression définitive :
 * archivage soft delete, indépendant du cycle de vie métier porté par `etat_id`.
 *
 * **Écarts assumés :**
 * - `numero_ticket_client` calculé côté serveur (MAX+1 par client, comme le legacy) ;
 *   l'index unique `(client_id, numero_ticket_client)` transforme un doublon en erreur.
 * - `validee_par_administrateur` en lecture seule (2026-09-23) : seul le portail client
 *   l'écrit (`EspaceClient\DemandeInterventionRequest`), pas l'écran AXN legacy.
 * - Mail de notification (`SendMailTache2`) et recalcul de synthèse contrat
 *   (`calcul_synthese_contrat`) : Phases 10 et 8, pas encore disponibles.
 */
class DemandesInterventionsController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', DemandeIntervention::class);

        $request->session()->put('demandes-interventions-qs', $request->query());

        $listing = app(DemandesInterventionsListing::class, ['client' => $client]);

        return view('admin.clients.demandes-interventions.list', $listing->viewData('demandes', [
            'client' => $client,
            'etats' => EtatTache::options(),
            'demandesArchivees' => $client->demandesInterventions()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des demandes archivées du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', DemandeIntervention::class);

        $listing = app(DemandesInterventionsArchivesListing::class, ['client' => $client]);

        return view('admin.clients.demandes-interventions.archives', $listing->viewData('demandes', [
            'client' => $client,
            'etats' => EtatTache::options(),
        ]));
    }

    public function edit(Client $client, DemandeIntervention $demande): View
    {
        Gate::authorize('update', $demande);

        return view('admin.clients.demandes-interventions.edit', array_merge(
            $this->donneesFormulaire($client, $demande),
            [
                'demande' => $demande,
                'interventions' => $demande->interventions()
                    ->with('intervenants')
                    ->orderBy('numero_sequence')
                    ->get(),
                'fichiers' => $demande->fichiersJoints(),
            ],
        ));
    }

    public function update(
        Client $client,
        DemandeIntervention $demande,
        DemandeInterventionRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $demande);

        $demande->update($request->validated());

        notify()->success('La demande d’intervention a été modifiée.');

        return to_route('admin.clients.demandes-interventions.edit', [$client, $demande]);
    }

    /**
     * Archivage d'une demande (soft delete) : comptes-rendus et fichiers conservés.
     */
    public function archive(Client $client, DemandeIntervention $demande): RedirectResponse
    {
        Gate::authorize('update', $demande);

        $demande->delete();

        notify()->success('La demande d’intervention a été archivée.');

        return back();
    }

    public function restore(Client $client, DemandeIntervention $demande): RedirectResponse
    {
        Gate::authorize('update', $demande);

        $demande->restore();

        notify()->success('La demande d’intervention a été restaurée.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesFormulaire(Client $client, ?DemandeIntervention $demande = null): array
    {
        return ['client' => $client, ...ListesDemandeIntervention::pour($client, $demande)];
    }
}
