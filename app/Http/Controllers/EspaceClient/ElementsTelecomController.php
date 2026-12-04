<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\ElementsTelecomListing;
use App\Models\ElementTelecom;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Éléments télécom du client connecté (legacy `clt_element_telecom.php` côté client).
 * **Lecture seule intégrale**, administrateur client compris, comme les éléments réseau (édition réservée au profil AXN, `$LogProfil == "ADM"`). ElementTelecomPolicy répond `false` à `create`/`update` pour tout `Client`.
 * Modèle minimal : un libellé et un statut d'archivage.
 * Même correction d'accès que réseau et imprimantes (absent de `$permissions` legacy) : règle du trait App\Policies\Concerns\AccesPortailClient.
 */
class ElementsTelecomController
{
    use PortailClient;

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
     * Fiche d'un élément télécom, en consultation.
     * **Écart documenté** : le legacy n'affichait pas de demandes d'intervention ici (cf. `doc/analyse-metier/07-reseau-telecom.md`), mais la relation `elementable` existe et le formulaire de demande propose déjà ces éléments ; les masquer serait un trou d'affichage.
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
}
