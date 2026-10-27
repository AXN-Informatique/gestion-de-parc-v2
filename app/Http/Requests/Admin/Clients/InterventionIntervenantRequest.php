<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une ligne de temps par intervenant (legacy `clt_tache.php`,
 * bloc « intervenants », `t97_intervenant_tache`).
 *
 * Le legacy ne contrôlait que le format des heures/minutes (numérique ou « - »
 * pour une régularisation, minutes ≤ 59) côté JavaScript. Les valeurs
 * négatives sont réelles en données (régularisations) et volontairement
 * acceptées ici : aucune borne basse n'est posée sur les deux durées,
 * contrairement au temps de trajet de l'intervention (InterventionRequest),
 * qui n'en a jamais côté legacy.
 *
 * Requête partagée entre `store()` (ajout d'une ligne) et `update()` (édition
 * d'une ligne déjà rattachée à un intervenant précis, cf. le paramètre de
 * route) : `intervenant_id` n'est donc obligatoire qu'à l'ajout — régression
 * du 2026-09-23, le formulaire de mise à jour d'une ligne ne l'a jamais posté
 * et échouait silencieusement la validation (« le champ intervenant est
 * obligatoire ») quoi que l'utilisateur saisisse.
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
