<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\AppSettings;

use App\Http\Requests\Admin\Parameters\AppSettingsRequest;
use App\Services\Settings\AppSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Onglet « Gestion de parc » des réglages application.
 *
 * Décision D3 (ANALYSE-PARAMETRES.md § 6) : la table `parametres` du legacy n'est pas
 * reprise (une seule ligne, `message_mail_envoi_fiche_intervention`, lue par code).
 * Le paramètre rejoint le service AppSettings.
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

        return to_route('admin.parameters.app-settings.gestion-parc.edit');
    }
}
