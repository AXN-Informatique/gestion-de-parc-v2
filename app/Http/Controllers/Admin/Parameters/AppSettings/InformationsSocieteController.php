<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\AppSettings;

use App\Http\Requests\Admin\Parameters\AppSettingsRequest;
use App\Services\Settings\AppSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class InformationsSocieteController
{
    public function edit(): View
    {
        return view('admin.parameters.app-settings.index', [
            'activeTab' => 'informations-societe',
        ]);
    }

    public function update(AppSettingsRequest $request, AppSettings $settings): RedirectResponse
    {
        $settings->updateWithRequest($request);

        notify()->success('Les informations société ont été modifiées.');

        return to_route('admin.parameters.app-settings.informations-societe.edit');
    }
}
