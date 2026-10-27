<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\AppSettings;

use App\Http\Requests\Admin\Parameters\AppSettingsRequest;
use App\Services\Settings\AppSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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

        return redirect()->route('admin.parameters.app-settings.administration-interface.edit');
    }
}
