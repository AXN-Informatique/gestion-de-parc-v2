<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Profile;

use App\Enums\AdminTheme;
use App\Http\Requests\Admin\Profile\UpdateAppearanceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Onglet « Apparence » du profil : thème d'interface de l'utilisateur connecté.
 *
 * L'utilisateur n'est jamais lu depuis la requête (ni identifiant ni formulaire) :
 * seul son propre thème peut être modifié.
 */
class AppearanceController
{
    public function edit(Request $request): View
    {
        return view('admin.profile.appearance', [
            'currentTheme' => AdminTheme::forUser($request->user()),
            'themes' => AdminTheme::cases(),
        ]);
    }

    public function update(UpdateAppearanceRequest $request): RedirectResponse
    {
        $theme = $request->enum('admin_theme', AdminTheme::class);

        // Horizon est le thème par défaut : stocké comme « aucun choix » (NULL).
        // forceFill : la liste des colonnes « guardables » est mise en cache, la colonne ajoutée
        // par migration serait ignorée par fill() dans un processus qui migre puis écrit (tests).
        $request->user()
            ->forceFill(['admin_theme' => $theme === AdminTheme::default() ? null : $theme->value])
            ->save();

        notify()->success(trans('appearance.saved'));

        return to_route('admin.profile.appearance.edit');
    }
}
