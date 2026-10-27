<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\InterventionIntervenantRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\IntervenantIntervention;
use App\Models\Intervention;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Temps par intervenant sur un compte-rendu d'intervention (legacy
 * `clt_tache.php`, bloc « intervenants », `t97_intervenant_tache`).
 *
 * Rouvert le 2026-09-23 : le personnel AXN est désormais importé dans `users`
 * (`intervenants:import`), ce qui débloque la saisie que Phase 7 avait laissée
 * en lecture seule faute de comptes à assigner. Les droits suivent ceux du
 * compte-rendu parent (`InterventionPolicy::update`) : pas de policy dédiée,
 * une ligne de temps n'a pas d'existence sans son intervention.
 */
class InterventionIntervenantsController
{
    public function store(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        InterventionIntervenantRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $intervention->intervenants()->create($request->validated());

        notify()->success('Le temps de l’intervenant a été ajouté.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    public function update(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        IntervenantIntervention $intervenant,
        InterventionIntervenantRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $intervenant->update($request->validated());

        notify()->success('Le temps de l’intervenant a été modifié.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    public function destroy(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        IntervenantIntervention $intervenant,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $intervenant->delete();

        notify()->success('Le temps de l’intervenant a été retiré.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }
}
