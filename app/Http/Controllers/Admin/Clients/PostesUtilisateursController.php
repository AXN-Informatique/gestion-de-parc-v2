<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Association des utilisateurs de l'annuaire à un poste
 * (legacy `clt_poste_utilisateur_frm.php`).
 *
 * Même principe que PostesEcransController, avec un contrôle supplémentaire : le
 * catalogue est restreint aux utilisateurs du client propriétaire du poste, un
 * poste ne pouvant pas être rattaché à l'annuaire d'un autre client (le legacy ne
 * revérifiait rien à ce stade).
 */
class PostesUtilisateursController
{
    public function update(Client $client, Poste $poste, Request $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        // Les utilisateurs archivés ne sont plus proposés à l'ajout, mais ceux
        // déjà rattachés au poste restent conservés s'ils sont resoumis (RT-4d).
        $ids = $client->utilisateurs()
            ->actifsOuCourant($poste->utilisateurs()->withTrashed()->pluck('utilisateurs.id')->all())
            ->whereKey($request->array('ids'))
            ->pluck('id')
            ->all();

        $poste->utilisateurs()->sync($ids);

        notify()->success('Les utilisateurs du poste ont été mis à jour.');

        return back();
    }
}
