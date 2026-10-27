<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Listings\EspaceClient\ElementsTelecomListing;
use App\Models\Client;
use App\Models\ElementTelecom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Éléments télécom du client connecté — portail self-service (legacy
 * `clt_element_telecom.php` vu depuis un compte client).
 *
 * **Lecture seule intégrale**, administrateur client compris, pour la même raison
 * que les éléments réseau : le legacy réserve l'édition au profil AXN
 * (`$LogProfil == "ADM"`). ElementTelecomPolicy répond `false` à `create` et
 * `update` pour tout `Client`.
 *
 * Le modèle est le plus pauvre du parc : un libellé et un statut d'archivage —
 * ni adresse IP, ni caractéristiques, ni champ chiffré.
 *
 * Même correction d'accès que les éléments réseau et les imprimantes : l'écran
 * n'apparaissait dans aucune entrée de `$permissions` legacy alors que son
 * contenu est conçu pour un accès client. La règle appliquée est celle du trait
 * App\Policies\Concerns\AccesPortailClient.
 */
class ElementsTelecomController
{
    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', ElementTelecom::class);

        $request->session()->put('espace-client-elements-telecom-qs', $request->query());

        $listing = app(ElementsTelecomListing::class, ['client' => $client]);

        return view('espace-client.elements-telecom.list', $listing->viewData('elementsTelecom', [
            'client' => $client,
        ]));
    }

    /**
     * Fiche d'un élément télécom, en consultation.
     *
     * Le legacy ne proposait aucun bloc « demandes d'intervention » sur cet écran
     * (cf. `doc/analyse-metier/07-reseau-telecom.md`), mais la relation
     * polymorphique `elementable` existe bien côté modèle depuis la Phase 7 et le
     * formulaire de demande du portail propose déjà les éléments télécom : la
     * donnée est donc réelle, et la masquer serait un trou d'affichage plutôt
     * qu'une fidélité utile. Elle est affichée ici — écart documenté.
     */
    public function show(ElementTelecom $elementTelecom): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $elementTelecom);

        return view('espace-client.elements-telecom.show', [
            'client' => $client,
            'elementTelecom' => $elementTelecom,
            'demandesInterventions' => $elementTelecom->demandesInterventions()
                ->with('etat')
                ->withCount('interventions')
                ->orderByDesc('date_demande')
                ->orderByDesc('numero_ticket_client')
                ->get(),
        ]);
    }

    /**
     * Client authentifié sur le garde `client`.
     *
     * Le groupe de middlewares `axn-auth-client` garantit sa présence ; le
     * `abort_unless` n'est qu'un garde-fou de typage.
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }
}
