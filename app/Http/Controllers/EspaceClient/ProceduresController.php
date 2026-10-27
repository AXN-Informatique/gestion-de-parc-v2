<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Listings\EspaceClient\ProceduresListing;
use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Procédures documentaires du client connecté — portail self-service (legacy
 * `procedure.php` vu depuis un compte client).
 *
 * **Accès ouvert à tout compte client authentifié**, contrairement aux écrans de
 * parc des Lots 2 et 3 : le legacy déclare `$permissions['procedure'] = 4`, soit
 * le niveau le moins privilégié (Utilisateur-Client). L'utilisateur simple d'un
 * client « complexe » y a donc droit lui aussi — le trait
 * App\Policies\Concerns\AccesPortailClient n'est **pas** appliqué sur ce domaine,
 * ProcedurePolicy::viewAny() répond `true` à tout `Client`, comme
 * DemandeInterventionPolicy.
 *
 * **Lecture seule intégrale**, administrateur client compris : `procedure.php`
 * n'ouvre le formulaire en écriture (titre, description, case « visible client »,
 * ajout/suppression de fichier joint) que si `$LogProfil == "ADM"`, et pose
 * `$ReadOnly` sur tous les champs sinon. Il n'y a donc ni `create`/`store`, ni
 * `update` ici, et ProcedurePolicy répond `false` à ces deux capacités pour tout
 * `Client`.
 *
 * **Deux règles de visibilité, pas une seule** :
 *
 *  - la **liste** ne montre que les procédures `visible_client = true`, filtre
 *    porté par ProceduresListing (legacy `$sql_visible`) ;
 *  - la **fiche** applique la même exigence, via la policy. C'est une correction
 *    délibérée d'un bug de contrôle d'accès du legacy : `procedure.php` ne
 *    vérifiait, pour une consultation directe par `id_procedure`, que
 *    l'appartenance (`id_client_fk`) — un client pouvait donc ouvrir par URL une
 *    procédure non visible de son propre compte, alors que
 *    `procedure_fichier_telechargement.php`, lui, exigeait bien
 *    `visible_client = 1` ET l'appartenance. C'est cette règle stricte, la seule
 *    cohérente des deux, qui s'applique partout côté client ici (fiche comme
 *    téléchargement de fichier joint).
 *
 * Comme les autres contrôleurs du portail : pas de `{client}` dans les URL (il
 * vient du garde), et `Gate::forUser()` partout — `Gate::authorize()` résoudrait
 * l'utilisateur du garde par défaut (`web`), vide ici.
 */
class ProceduresController
{
    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', Procedure::class);

        $request->session()->put('espace-client-procedures-qs', $request->query());

        $listing = app(ProceduresListing::class, ['client' => $client]);

        return view('espace-client.procedures.list', $listing->viewData('procedures', [
            'client' => $client,
        ]));
    }

    /**
     * Fiche d'une procédure, en consultation.
     *
     * La description est déchiffrée par le cast `encrypted` du modèle : elle
     * s'affiche en clair sans traitement ici. Le legacy avait d'ailleurs sur ce
     * point un second bug (`procedure_print_pop.php` imprimait la chaîne
     * chiffrée), rendu impossible par le cast.
     */
    public function show(Procedure $procedure): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $procedure);

        return view('espace-client.procedures.show', [
            'client' => $client,
            'procedure' => $procedure,
            'fichiers' => $procedure->fichiersJoints(),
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
