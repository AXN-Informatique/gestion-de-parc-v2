<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\ElementsReseauListing;
use App\Models\ElementReseau;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Éléments réseau du client connecté (legacy `clt_element_reseau.php` côté client).
 * **Lecture seule intégrale**, administrateur client compris : le legacy réserve l'édition au profil AXN (`$LogProfil == "ADM"`). Ni `create`/`store`, ni `update`, ni archivage ; ElementReseauPolicy répond `false` à `create`/`update` pour tout `Client`.
 * Pas de `{client}` dans les URL (garde) ; `Gate::forUser()` partout (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 * Accès : l'écran était absent de `$permissions` legacy (oubli, comme `clt_imprimante.php`, corrigé le 2026-09-22) ; la règle est celle du trait App\Policies\Concerns\AccesPortailClient.
 */
class ElementsReseauController
{
    use PortailClient;

    /**
     * Valeur de la bascule d'affichage des caractéristiques.
     * Legacy : lien « Afficher / Masquer les données de la liste » (`?liste_masque=true/false`), sans persistance ; reproduit par un paramètre GET relu à chaque affichage.
     */
    private const string CARACTERISTIQUES_VISIBLES = 'visible';

    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', ElementReseau::class);

        $request->session()->put('espace-client-elements-reseau-qs', $request->query());

        $listing = app(ElementsReseauListing::class, ['client' => $client]);

        return view('espace-client.elements-reseau.list', $listing->viewData('elementsReseau', [
            'client' => $client,
            // Masquées par défaut, exactement comme le legacy : il fallait cliquer
            // sur « Afficher les données de la liste » pour les voir.
            'caracteristiquesVisibles' => $request->query('caracteristiques') === self::CARACTERISTIQUES_VISIBLES,
            'parametreCaracteristiquesVisibles' => self::CARACTERISTIQUES_VISIBLES,
        ]));
    }

    /**
     * Fiche d'un élément réseau, en consultation.
     * Caractéristiques toujours en clair (le masquage legacy ne concernait que la liste) ; déchiffrement par le cast `encrypted`.
     */
    public function show(ElementReseau $elementReseau): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $elementReseau);

        return view('espace-client.elements-reseau.show', [
            'client' => $client,
            'elementReseau' => $elementReseau,
            'demandesInterventions' => $elementReseau->demandesInterventions()
                ->with('etat')
                ->withCount('interventions')
                ->orderByDesc('date_demande')
                ->orderByDesc('numero_ticket_client')
                ->get(),
        ]);
    }
}
