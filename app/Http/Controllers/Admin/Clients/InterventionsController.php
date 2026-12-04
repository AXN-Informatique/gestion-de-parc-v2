<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\InterventionsListing;
use App\Http\Requests\Admin\Clients\InterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\User;
use App\Services\Interventions\ListesCompteRendu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Comptes-rendus d'intervention d'une demande (legacy `clt_tache.php`, bloc
 * « compte-rendu »).
 *
 * Ressource imbriquée client → demande → intervention (scopeBindings : un id étranger
 * donne un 404). Pas de `destroy` ni d'activation : le legacy ne supprime jamais un
 * compte-rendu. Ajout via App\Livewire\AjoutCompteRenduModal.
 *
 * **Écarts assumés :**
 * - `verif_date_cm()` et le recalcul `calcul_synthese_contrat` : Phase 8 (pas de
 *   table `contrats_maintenance` à l'époque).
 * - L'envoi de la fiche par e-mail (Phase 10) renseigne seul `date_envoi_mail` et
 *   `destinataires_mail` : colonnes affichées, non éditables.
 */
class InterventionsController
{
    public function __construct(
        private readonly ListesCompteRendu $listes,
    ) {}

    public function list(Client $client, DemandeIntervention $demande, Request $request): View
    {
        Gate::authorize('viewAny', Intervention::class);

        $request->session()->put('interventions-qs', $request->query());

        $listing = app(InterventionsListing::class, ['demande' => $demande]);

        return view('admin.clients.demandes-interventions.interventions.list', $listing->viewData('interventions', [
            'client' => $client,
            'demande' => $demande,
        ]));
    }

    public function edit(Client $client, DemandeIntervention $demande, Intervention $intervention): View
    {
        Gate::authorize('update', $intervention);

        return view('admin.clients.demandes-interventions.interventions.edit', array_merge(
            ['client' => $client, 'demande' => $demande],
            $this->listes->pour($client, $intervention),
            [
                'intervention' => $intervention,
                'intervenants' => $intervention->intervenants()->with('intervenant')->get(),
                'techniciens' => User::query()
                    ->orderBy('lastname')
                    ->orderBy('firstname')
                    ->get()
                    ->pluck('name', 'id')
                    ->all(),
                'fichiers' => $intervention->fichiersJoints(),
            ],
        ));
    }

    public function update(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        InterventionRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $intervention->update($request->validated());

        $demande->rafraichirDureeTotale();

        notify()->success('Le compte-rendu d’intervention a été modifié.');

        return to_route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }
}
