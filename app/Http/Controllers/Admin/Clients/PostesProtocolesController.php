<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Requests\Admin\Clients\PosteProtocoleRequest;
use App\Models\Client;
use App\Models\Poste;
use App\Models\PosteProtocole;
use App\Models\Protocole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Configurations réseau d'un poste (legacy `clt_poste_protocole_frm.php`).
 *
 * Ressource imbriquée sous le poste. Pas de `list` (affichées sur la fiche poste), ni
 * d'`enable`/`disable`. `destroy` est un écart assumé : le legacy n'offrait aucun
 * moyen de retirer une configuration.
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
            'protocoles' => Protocole::options(),
        ]);
    }

    public function store(Client $client, Poste $poste, PosteProtocoleRequest $request): RedirectResponse
    {
        Gate::authorize('create', PosteProtocole::class);

        $poste->protocoles()->create($request->validated());

        notify()->success('La configuration réseau a été ajoutée.');

        return to_route('admin.clients.postes.edit', [$client, $poste]);
    }

    public function edit(Client $client, Poste $poste, PosteProtocole $protocole): View
    {
        Gate::authorize('update', $protocole);

        return view('admin.clients.postes.protocoles.edit', [
            'client' => $client,
            'poste' => $poste,
            'protocole' => $protocole,
            'protocoles' => Protocole::options($protocole->protocole_id),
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

        return to_route('admin.clients.postes.edit', [$client, $poste]);
    }

    public function destroy(Client $client, Poste $poste, PosteProtocole $protocole): RedirectResponse
    {
        Gate::authorize('delete', $protocole);

        $protocole->delete();

        notify()->success('La configuration réseau a été supprimée.');

        return to_route('admin.clients.postes.edit', [$client, $poste]);
    }
}
