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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Comptes-rendus d'intervention d'une demande (legacy `clt_tache.php`, bloc
 * « compte-rendu » du formulaire).
 *
 * Ressource imbriquée à deux niveaux (client → demande → intervention), même
 * patron que les configurations réseau d'un poste en Phase 3 : la demande est
 * résolue à travers le client et l'intervention à travers la demande
 * (scopeBindings), un id étranger donne donc un 404 et non la fiche d'un autre
 * client.
 *
 * Pas de `destroy` ni de `enable`/`disable` : le legacy ne supprime jamais un
 * compte-rendu et n'a pas de notion d'actif sur cette entité. L'ajout se fait
 * dans une modale (App\Livewire\AjoutCompteRenduModal), sans route dédiée.
 *
 * **Écarts assumés, documentés :**
 * - Le contrôle `verif_date_cm()` (alerte si la date de réalisation sort de la
 *   période du contrat) et le recalcul de synthèse `calcul_synthese_contrat`
 *   relèvent de la Phase 8 : la table `contrats_maintenance` n'existe pas encore.
 * - L'envoi de la fiche par e-mail (`clt_tache_mail.php`) et les sorties
 *   PDF/impression relèvent de la Phase 10. C'est cet envoi, et lui seul, qui
 *   renseigne `date_envoi_mail`/`destinataires_mail` : ces colonnes ne sont donc
 *   pas éditables ici, seulement affichées.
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

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }
}
