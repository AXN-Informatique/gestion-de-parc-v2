<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Listings\EspaceClient\ElementsReseauListing;
use App\Models\Client;
use App\Models\ElementReseau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Éléments réseau du client connecté — portail self-service (legacy
 * `clt_element_reseau.php` vu depuis un compte client).
 *
 * **Lecture seule intégrale**, administrateur client compris : contrairement au
 * poste (dont le champ « Détails / Chronologie » restait saisissable), le legacy
 * réserve strictement l'édition de cet écran au profil AXN (`$LogProfil ==
 * "ADM"`) et pose `$ReadOnly`/`$Disabled` sur tous les champs pour les profils
 * client. Il n'y a donc ni `create`/`store`, ni `update`, ni archivage —
 * ElementReseauPolicy répond `false` à `create` et `update` pour tout `Client`.
 *
 * Comme les autres contrôleurs du portail : pas de `{client}` dans les URL (il
 * vient du garde), et `Gate::forUser()` partout — `Gate::authorize()` résoudrait
 * l'utilisateur du garde par défaut (`web`), vide ici.
 *
 * L'écran n'apparaissait dans aucune entrée de `$permissions` côté legacy, ce qui
 * le rendait théoriquement réservé au niveau 1 alors que tout son contenu est
 * conçu pour un accès client (filtrage `$SQL_WhereClient`, champs verrouillés
 * selon le profil). Même oubli de configuration que `clt_imprimante.php`, corrigé
 * de la même façon (décision du 2026-09-22) : la règle d'accès est celle du trait
 * App\Policies\Concerns\AccesPortailClient.
 */
class ElementsReseauController
{
    /**
     * Valeur du paramètre de bascule d'affichage des caractéristiques.
     *
     * Le legacy proposait un lien « Afficher / Masquer les données de la liste »
     * (`?liste_masque=true/false`) qui remplaçait la colonne « Caractéristiques »
     * par `***************` tant qu'elle n'était pas demandée. Reproduit ici par
     * un simple paramètre GET relu à chaque affichage : pas de persistance côté
     * legacy non plus, donc rien à mettre en session.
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
     *
     * Les caractéristiques y sont toujours en clair : le masquage du legacy ne
     * portait que sur le tableau de la liste, pas sur la fiche. Le déchiffrement
     * est assuré par le cast `encrypted` du modèle.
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
