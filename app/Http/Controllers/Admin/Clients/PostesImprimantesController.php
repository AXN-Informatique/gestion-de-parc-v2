<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Association des imprimantes du client à un poste, avec l'indicateur « locale »
 * (legacy `clt_poste_imprimante_frm.php`).
 *
 * Repris de la Phase 3 (reporté à l'époque : `imprimantes` n'existait pas encore
 * avant la Phase 4). Mêmes principes que `PostesEcransController` : un seul
 * formulaire de cases à cocher sur la fiche poste plutôt qu'une popup, IDOR fermé
 * en confrontant les ids reçus au catalogue des imprimantes du client.
 *
 * Pas de policy dédiée : associer une imprimante, c'est modifier le poste.
 */
class PostesImprimantesController
{
    public function update(Client $client, Poste $poste, Request $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        // Les imprimantes archivées ne sont plus proposées à l'ajout, mais celles
        // déjà rattachées au poste restent conservées si elles sont resoumises
        // (RT-4d).
        $idsCoches = $client->imprimantes()
            ->actifsOuCourant($poste->imprimantes()->withTrashed()->pluck('imprimantes.id')->all())
            ->whereKey($request->array('ids'))
            ->pluck('id')
            ->all();

        $idsLocales = array_map(intval(...), $request->array('locale'));

        $poste->imprimantes()->sync(array_combine(
            $idsCoches,
            array_map(
                fn (int $id): array => ['est_locale' => \in_array($id, $idsLocales, true)],
                $idsCoches,
            ),
        ));

        notify()->success('Les imprimantes du poste ont été mises à jour.');

        return back();
    }
}
