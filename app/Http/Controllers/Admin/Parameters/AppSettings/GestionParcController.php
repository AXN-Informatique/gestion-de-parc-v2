<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\AppSettings;

use App\Http\Requests\Admin\Parameters\AppSettingsRequest;
use App\Services\Settings\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Onglet « Gestion de parc » des réglages application.
 *
 * Décision D3 (ANALYSE-PARAMETRES.md § 6) : la table `parametres` du legacy
 * gestion-de-parc n'est pas reprise. Elle ne contenait qu'une seule ligne
 * (`message_mail_envoi_fiche_intervention`), lue par code et non par id
 * (clt_tache_mail.php:184), et son AUTO_INCREMENT à 2 prouve qu'aucun autre
 * paramètre n'a jamais été créé malgré le formulaire de création libre. Le
 * paramètre rejoint donc le service AppSettings du starter.
 */
class GestionParcController
{
    public function edit(): View
    {
        return view('admin.parameters.app-settings.index', [
            'activeTab' => 'gestion-parc',
        ]);
    }

    public function update(AppSettingsRequest $request, AppSettings $settings): RedirectResponse
    {
        $settings->updateWithRequest($request);

        notify()->success('Les réglages de gestion de parc ont été modifiés.');

        return redirect()->route('admin.parameters.app-settings.gestion-parc.edit');
    }
}
