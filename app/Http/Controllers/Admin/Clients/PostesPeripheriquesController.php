<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\Peripherique;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Association des périphériques à un poste
 * (legacy `clt_poste_peripherique_frm.php`).
 *
 * Même principe que PostesEcransController : le formulaire de cases à cocher de
 * la fiche poste remplace la popup du legacy, et l'association est appliquée en
 * une seule synchronisation.
 */
class PostesPeripheriquesController
{
    public function update(Client $client, Poste $poste, Request $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        // Les périphériques archivés ne sont plus proposés à l'ajout, mais ceux
        // déjà rattachés au poste restent conservés s'ils sont resoumis (RT-4d).
        $ids = Peripherique::query()
            ->actifsOuCourant($poste->peripheriques()->withTrashed()->pluck('peripheriques.id')->all())
            ->whereKey($request->array('ids'))
            ->pluck('id')
            ->all();

        $poste->peripheriques()->sync($ids);

        notify()->success('Les périphériques du poste ont été mis à jour.');

        return back();
    }
}
