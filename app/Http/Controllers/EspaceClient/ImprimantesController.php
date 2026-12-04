<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\ImprimantesListing;
use App\Models\Imprimante;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Imprimantes du client connecté (legacy `clt_imprimante.php` côté client).
 * **Lecture seule intégrale**, administrateur client compris (champs déjà verrouillés hors profil AXN dans le legacy). ImprimantePolicy répond `false` à `create`/`update` pour tout `Client`.
 * `commentaires` (cast `encrypted`) n'est **jamais** transmis aux vues : note d'exploitation réservée au profil `ADM`.
 * Pas de `{client}` dans les URL (garde) ; `Gate::forUser()` partout (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 * Accès : écran absent de `$permissions` legacy (oubli corrigé le 2026-09-22) ; même règle que les postes, via App\Policies\Concerns\AccesPortailClient.
 */
class ImprimantesController
{
    use PortailClient;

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
}
