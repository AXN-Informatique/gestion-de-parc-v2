<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Association des licences logicielles du client à un poste
 * (legacy `clt_poste_logiciel_frm.php`).
 *
 * Reporté de la Phase 3 : la table cible `clients_logiciels` n'existait pas
 * encore. Mêmes principes que `PostesEcransController` — un seul formulaire de
 * cases à cocher sur la fiche poste plutôt qu'une popup.
 *
 * Le catalogue confronté aux identifiants reçus n'est pas un référentiel
 * global : ce sont les licences de CE client, ce qui ferme l'IDOR consistant à
 * installer chez un client une licence appartenant à un autre.
 *
 * Pas de policy dédiée : associer une licence, c'est modifier le poste.
 */
class PostesClientsLogicielsController
{
    public function update(Client $client, Poste $poste, Request $request): RedirectResponse
    {
        Gate::authorize('update', $poste);

        $ids = $client->logiciels()
            ->whereKey($request->array('ids'))
            ->pluck('id')
            ->all();

        $poste->logiciels()->sync($ids);

        notify()->success('Les logiciels du poste ont été mis à jour.');

        return back();
    }
}
