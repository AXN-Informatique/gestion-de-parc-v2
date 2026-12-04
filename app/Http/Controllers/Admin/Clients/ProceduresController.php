<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ProceduresListing;
use App\Http\Requests\Admin\Clients\ProcedureRequest;
use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des procédures documentaires d'un client
 * (legacy `procedure.php`).
 *
 * Ressource imbriquée : client imposé par la route. Pas de `enable`/`disable` ni de
 * `destroy` (le legacy ne supprime que les fichiers joints, cf. ProcedureFichiersController).
 * Création en modale de la liste, modification (procédure et fichiers) dans la modale
 * ModificationProcedureModal. Le cast `encrypted` gère la description.
 * **Gap documenté** : l'impression de la description (`procedure_print_pop.php`) n'est pas
 * reprise, l'impression navigateur de la fiche suffit.
 */
class ProceduresController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', Procedure::class);

        $request->session()->put('procedures-qs', $request->query());

        $listing = app(ProceduresListing::class, ['client' => $client]);

        return view('admin.clients.procedures.list', $listing->viewData('procedures', [
            'client' => $client,
            // Instance vierge pour la modale de création.
            'procedure' => new Procedure,
        ]));
    }

    public function store(Client $client, ProcedureRequest $request): RedirectResponse
    {
        Gate::authorize('create', Procedure::class);

        $donnees = $request->validated();

        // Le legacy fixait la date de création au jour de l'insertion, puis
        // l'affichait en lecture seule : comportement conservé.
        $donnees['date_creation'] = now()->toDateString();
        $donnees['date_revision'] = null;

        $procedure = $client->procedures()->create($donnees);

        notify()->success('La procédure a été créée.');

        // Retour à la liste, modale de modification ouverte sur la nouvelle
        // procédure pour y joindre des fichiers.
        return redirect()
            ->route('admin.clients.procedures.list', $client)
            ->with('procedure-a-modifier', $procedure->id);
    }
}
