<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\AppSettings;

use App\Http\Requests\Admin\Parameters\AppSettingsRequest;
use App\Services\Settings\AppSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdministrationInterfaceController
{
    public function edit(): View
    {
        return view('admin.parameters.app-settings.index', [
            'activeTab' => 'administration-interface',
        ]);
    }

    public function update(AppSettingsRequest $request, AppSettings $settings): RedirectResponse
    {
        $settings->updateWithRequest($request);

        notify()->success('Les réglages de l\'interface d\'administration ont été modifiés.');

        return to_route('admin.parameters.app-settings.administration-interface.edit');
    }
}
