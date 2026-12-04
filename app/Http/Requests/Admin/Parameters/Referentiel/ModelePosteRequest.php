<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters\Referentiel;

use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\TypePoste;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un modèle de poste (legacy `modele_poste.php` / `_pop.php`).
 *
 * Écarts assumés :
 *  - D20 : `type_poste_id` obligatoire. Le legacy proposait « Aucun » pour le type, d'où un `INSERT … NULL` toujours en échec sur une colonne NOT NULL (R14-2).
 *  - D24 : unicité du triplet validée ici plutôt que l'erreur MySQL 1062 brute (index `marque_type_modele`, R14-1).
 */
class ModelePosteRequest extends FormRequest
{
    public function rules(): array
    {
        $modelePoste = $this->route('modelePoste');

        return [
            'marque_id' => [
                'required',
                Rule::exists(Marque::class, 'id'),
            ],
            'type_poste_id' => [
                'required',
                Rule::exists(TypePoste::class, 'id'),
            ],
            // Le legacy autorise un modèle vide (33 lignes en base, D40).
            'modele' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('modeles_postes', 'modele')
                    ->where('marque_id', $this->input('marque_id'))
                    ->where('type_poste_id', $this->input('type_poste_id'))
                    ->ignore($modelePoste instanceof ModelePoste ? $modelePoste : null),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'modele' => (string) $this->input('modele'),
        ]);
    }

    public function messages(): array
    {
        return [
            'modele.unique' => 'Ce modèle existe déjà pour cette marque et ce type de poste.',
        ];
    }

    public function attributes(): array
    {
        return [
            'marque_id' => '« marque »',
            'type_poste_id' => '« type de poste »',
            'modele' => '« modèle »',
        ];
    }
}
