<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ProceduresListing;
use App\Http\Requests\Admin\Clients\ProcedureRequest;
use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des procédures documentaires d'un client
 * (legacy `procedure.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — le legacy forçait déjà `id_client_fk` au client de
 * session et refusait la page tant qu'aucun client n'était sélectionné.
 *
 * Pas de `enable`/`disable` : contrairement aux ressources des Phases 2 à 5, le
 * legacy n'a aucune notion d'actif/inactif sur une procédure. Pas de `destroy`
 * non plus : aucun des 4 fichiers legacy du domaine ne supprime une procédure
 * (seuls ses fichiers joints le sont, cf. ProcedureFichiersController).
 *
 * Aucun chiffrement manuel ici : le cast `encrypted` du modèle chiffre la
 * description à l'assignation et la déchiffre à la lecture.
 *
 * **Gap documenté, hors périmètre de cette phase** : l'impression de la
 * description (legacy `procedure_print_pop.php`, popup qui déclenchait
 * `self.print()`) n'est pas reprise — la description reste consultable sur la
 * fiche, et l'impression navigateur de la page y suffit. Le bug de cette popup
 * (valeur affichée sans déchiffrement) est de toute façon éteint par le cast.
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
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', Procedure::class);

        return view('admin.clients.procedures.create', [
            'client' => $client,
            'procedure' => new Procedure,
        ]);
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

        return redirect()->route('admin.clients.procedures.edit', [$client, $procedure]);
    }

    public function edit(Client $client, Procedure $procedure): View
    {
        Gate::authorize('update', $procedure);

        return view('admin.clients.procedures.edit', [
            'client' => $client,
            'procedure' => $procedure,
            'fichiers' => $procedure->fichiersJoints(),
        ]);
    }

    public function update(Client $client, Procedure $procedure, ProcedureRequest $request): RedirectResponse
    {
        Gate::authorize('update', $procedure);

        $donnees = $request->validated();

        // Le legacy remettait `date_revision` à NOW() à chaque enregistrement :
        // la date affichée est celle de la dernière modification, pas une saisie.
        $donnees['date_revision'] = now()->toDateString();

        $procedure->update($donnees);

        notify()->success('La procédure a été modifiée.');

        return redirect()->route('admin.clients.procedures.edit', [$client, $procedure]);
    }
}
