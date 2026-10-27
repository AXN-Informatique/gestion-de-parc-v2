<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Listings\EspaceClient\ImprimantesListing;
use App\Models\Client;
use App\Models\Imprimante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Imprimantes du client connecté — portail self-service (legacy
 * `clt_imprimante.php` vu depuis un compte client).
 *
 * **Lecture seule intégrale**, administrateur client compris : le legacy
 * verrouillait déjà tous les champs de cet écran hors profil AXN. Il n'y a donc
 * ni `create`/`store`, ni `update`, ni archivage — ImprimantePolicy répond
 * `false` à `create` et `update` pour tout `Client`.
 *
 * Le champ « Commentaires » (`commentaires`, cast `encrypted`) n'est **jamais**
 * transmis aux vues du portail : le legacy le réservait au profil `ADM`, c'est
 * une note d'exploitation AXN.
 *
 * Comme les autres contrôleurs du portail : pas de `{client}` dans les URL (il
 * vient du garde), et `Gate::forUser()` partout — `Gate::authorize()` résoudrait
 * l'utilisateur du garde par défaut (`web`), vide ici.
 *
 * L'écran n'apparaissait dans aucune entrée de `$permissions` côté legacy, ce qui
 * le rendait théoriquement inaccessible aux clients alors que tout son contenu
 * est conçu pour eux : oubli de configuration corrigé ici (décision du
 * 2026-09-22). Il suit la même règle d'accès que les postes, portée par
 * App\Policies\Concerns\AccesPortailClient.
 */
class ImprimantesController
{
    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', Imprimante::class);

        $request->session()->put('espace-client-imprimantes-qs', $request->query());

        $listing = app(ImprimantesListing::class, ['client' => $client]);

        return view('espace-client.imprimantes.list', $listing->viewData('imprimantes', [
            'client' => $client,
            'sites' => $client->sites()->actifs()->orderBy('nom')->pluck('nom', 'id')->all(),
        ]));
    }

    public function show(Imprimante $imprimante): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $imprimante);

        $imprimante->load([
            'site',
            'modeleImprimante.marque',
            // Postes sur lesquels l'imprimante est installée, archivés compris :
            // le parc réel ne change pas parce qu'un poste a été archivé (RT-4d).
            'postes' => fn ($query) => $query->withTrashed()->orderBy('nom'),
        ]);

        return view('espace-client.imprimantes.show', [
            'client' => $client,
            'imprimante' => $imprimante,
            'demandesInterventions' => $imprimante->demandesInterventions()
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
