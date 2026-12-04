<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une ligne de temps par intervenant (legacy `clt_tache.php`,
 * bloc « intervenants », `t97_intervenant_tache`).
 *
 * Le legacy ne contrôlait que le format heures/minutes (numérique ou « - » pour une régularisation, minutes ≤ 59). Les valeurs négatives sont réelles (régularisations) : aucune borne basse, contrairement au temps de trajet (InterventionRequest).
 * Partagée par `store()` et `update()` : `intervenant_id` n'est obligatoire qu'à l'ajout (le formulaire de mise à jour ne le poste pas).
 */
class InterventionIntervenantRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'intervenant_id' => [
                $this->isMethod('post') ? 'required' : 'sometimes',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'duree_bureau_minutes' => ['nullable', 'integer'],
            'duree_site_minutes' => ['nullable', 'integer'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'duree_bureau_minutes' => $this->filled('duree_bureau_minutes') ? $this->input('duree_bureau_minutes') : 0,
            'duree_site_minutes' => $this->filled('duree_site_minutes') ? $this->input('duree_site_minutes') : 0,
        ]);
    }

    public function attributes(): array
    {
        return [
            'intervenant_id' => '« intervenant »',
            'duree_bureau_minutes' => '« temps bureau »',
            'duree_site_minutes' => '« temps sur site »',
        ];
    }
}
