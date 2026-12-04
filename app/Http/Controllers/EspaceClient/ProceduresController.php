<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\ProceduresListing;
use App\Models\Procedure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Procédures documentaires du client connecté (legacy `procedure.php` côté client).
 * **Accès ouvert à tout compte client** (legacy `$permissions['procedure'] = 4`), y compris l'utilisateur simple d'un client « complexe » : le trait AccesPortailClient n'est **pas** appliqué, ProcedurePolicy::viewAny() répond `true` à tout `Client`.
 * **Lecture seule intégrale** : `procedure.php` ouvre l'écriture au seul `$LogProfil == "ADM"`. ProcedurePolicy répond `false` à `create`/`update` pour tout `Client`.
 * **Visibilité** : la liste ne montre que `visible_client = true` (ProceduresListing) ; la fiche applique la même exigence via la policy. Correction d'un bug legacy : `procedure.php` ne vérifiait que `id_client_fk`, contrairement à `procedure_fichier_telechargement.php`.
 * Pas de `{client}` dans les URL (garde) ; `Gate::forUser()` partout (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 */
class ProceduresController
{
    use PortailClient;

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
     * La description est déchiffrée par le cast `encrypted` (le legacy imprimait la chaîne chiffrée dans `procedure_print_pop.php`).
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
}
