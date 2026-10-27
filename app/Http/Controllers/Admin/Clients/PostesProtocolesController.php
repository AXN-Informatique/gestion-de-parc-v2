<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\FamilleListe;
use App\Http\Requests\Admin\Clients\PosteProtocoleRequest;
use App\Models\Client;
use App\Models\Liste;
use App\Models\Poste;
use App\Models\PosteProtocole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Configurations réseau d'un poste (legacy `clt_poste_protocole_frm.php`).
 *
 * Ressource imbriquée sous le poste, lui-même imbriqué sous le client. Pas de
 * `list` : les configurations sont affichées directement sur la fiche poste, leur
 * volume par poste ne justifiant ni pagination ni recherche. Pas de
 * `enable`/`disable` non plus : une configuration réseau n'a pas d'indicateur
 * d'activité.
 *
 * `destroy` est un écart assumé : le legacy n'offrait aucun moyen de retirer une
 * configuration une fois créée, alors que c'est une opération légitime (poste
 * changeant de protocole, ligne saisie par erreur).
 */
class PostesProtocolesController
{
    public function create(Client $client, Poste $poste): View
    {
        Gate::authorize('create', PosteProtocole::class);

        return view('admin.clients.postes.protocoles.create', [
            'client' => $client,
            'poste' => $poste,
            'protocole' => new PosteProtocole,
            'protocoles' => Liste::optionsPour(FamilleListe::Protocole),
        ]);
    }

    public function store(Client $client, Poste $poste, PosteProtocoleRequest $request): RedirectResponse
    {
        Gate::authorize('create', PosteProtocole::class);

        $poste->protocoles()->create($request->validated());

        notify()->success('La configuration réseau a été ajoutée.');

        return redirect()->route('admin.clients.postes.edit', [$client, $poste]);
    }

    public function edit(Client $client, Poste $poste, PosteProtocole $protocole): View
    {
        Gate::authorize('update', $protocole);

        return view('admin.clients.postes.protocoles.edit', [
            'client' => $client,
            'poste' => $poste,
            'protocole' => $protocole,
            'protocoles' => Liste::optionsPour(FamilleListe::Protocole, $protocole->protocole_id),
        ]);
    }

    public function update(
        Client $client,
        Poste $poste,
        PosteProtocole $protocole,
        PosteProtocoleRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $protocole);

        $protocole->update($request->validated());

        notify()->success('La configuration réseau a été modifiée.');

        return redirect()->route('admin.clients.postes.edit', [$client, $poste]);
    }

    public function destroy(Client $client, Poste $poste, PosteProtocole $protocole): RedirectResponse
    {
        Gate::authorize('delete', $protocole);

        $protocole->delete();

        notify()->success('La configuration réseau a été supprimée.');

        return redirect()->route('admin.clients.postes.edit', [$client, $poste]);
    }
}
