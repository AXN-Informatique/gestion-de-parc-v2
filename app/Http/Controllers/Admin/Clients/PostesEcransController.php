<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\Ecran;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Association des écrans à un poste (legacy `clt_poste_ecran_frm.php`).
 *
 * Le legacy ouvrait une popup qui insérait ou supprimait ligne à ligne ; ici le
 * formulaire de cases à cocher, inclus dans la fiche poste, est appliqué en une
 * seule synchronisation.
 *
 * Pas de policy dédiée : associer un écran, c'est modifier le poste.
 *
 * Les identifiants reçus sont confrontés au catalogue avant écriture — le legacy
 * ne revérifiait rien (cf. IDOR relevés dans l'analyse métier).
 */
class PostesEcransController
{
    public function update(Client $client, Poste $poste, Request $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        // Les écrans archivés ne sont plus proposés à l'ajout, mais ceux déjà
        // rattachés au poste restent conservés s'ils sont resoumis (RT-4d).
        $ids = Ecran::query()
            ->actifsOuCourant($poste->ecrans()->withTrashed()->pluck('ecrans.id')->all())
            ->whereKey($request->array('ids'))
            ->pluck('id')
            ->all();

        $poste->ecrans()->sync($ids);

        notify()->success('Les écrans du poste ont été mis à jour.');

        return back();
    }
}
