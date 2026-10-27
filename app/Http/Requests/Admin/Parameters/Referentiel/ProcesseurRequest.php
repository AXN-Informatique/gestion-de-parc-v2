<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters\Referentiel;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un processeur (legacy `processeur.php` / `processeur_pop.php`).
 *
 * Le legacy ne contrôlait que `nom_processeur`, et uniquement côté client
 * (RT-3) ; aucune unicité n'était vérifiée — la base compte 19 groupes de
 * doublons, conservés à l'import (D12) : aucune règle d'unicité n'est ajoutée ici.
 */
class ProcesseurRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nom' => [
                'required',
                'string',
                'max:100',
            ],
            'compatible_windows_11' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'compatible_windows_11' => $this->boolean('compatible_windows_11'),
        ]);
    }

    public function attributes(): array
    {
        return [
            'nom' => '« nom »',
            'compatible_windows_11' => '« compatible Windows 11 »',
        ];
    }
}
