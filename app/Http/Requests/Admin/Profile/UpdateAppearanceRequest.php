<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Profile;

use App\Enums\AdminTheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Choix du thème d'interface par l'utilisateur connecté (onglet « Apparence »).
 *
 * L'autorisation se limite à être connecté : la requête ne désigne aucun
 * utilisateur, le contrôleur n'agit que sur `$request->user()`.
 */
class UpdateAppearanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'admin_theme' => ['required', 'string', Rule::enum(AdminTheme::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'admin_theme' => trans('appearance.attribute'),
        ];
    }
}
