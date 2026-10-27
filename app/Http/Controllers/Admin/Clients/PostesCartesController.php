<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Carte;
use App\Models\Client;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Association des cartes réseau à un poste (legacy `clt_poste_carte_frm.php`).
 *
 * Même principe que PostesEcransController : le formulaire de cases à cocher de
 * la fiche poste remplace la popup du legacy, et l'association est appliquée en
 * une seule synchronisation.
 */
class PostesCartesController
{
    public function update(Client $client, Poste $poste, Request $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        // Les cartes archivées ne sont plus proposées à l'ajout, mais celles déjà
        // rattachées au poste restent conservées si elles sont resoumises (RT-4d).
        $ids = Carte::query()
            ->actifsOuCourant($poste->cartes()->withTrashed()->pluck('cartes.id')->all())
            ->whereKey($request->array('ids'))
            ->pluck('id')
            ->all();

        $poste->cartes()->sync($ids);

        notify()->success('Les cartes réseau du poste ont été mises à jour.');

        return back();
    }
}
