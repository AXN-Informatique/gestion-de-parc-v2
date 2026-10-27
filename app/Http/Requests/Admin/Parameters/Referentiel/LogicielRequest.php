<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters\Referentiel;

use App\Enums\FamilleListe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un logiciel du catalogue (legacy `logiciel.php` /
 * `logiciel_pop.php`).
 *
 * Le legacy ne contrôlait que `nom_logiciel`, et uniquement côté client
 * (`CheckForm()`) ; aucune unicité n'était vérifiée avant INSERT/UPDATE :
 * aucune règle d'unicité n'est ajoutée ici non plus.
 *
 * L'indicateur d'activité du legacy (`t08_actif`) a été remplacé par l'archivage :
 * il n'est plus saisissable ici, un logiciel créé est toujours actif.
 */
class LogicielRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'editeur_id' => [
                'nullable',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::EditeurLogiciel->value),
            ],
            'nom' => [
                'required',
                'string',
                'max:100',
            ],
            'description' => [
                'nullable',
                'string',
                'max:65535',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'editeur_id' => $this->filled('editeur_id') ? $this->input('editeur_id') : null,
        ]);
    }

    public function attributes(): array
    {
        return [
            'editeur_id' => '« éditeur »',
            'nom' => '« nom »',
            'description' => '« description »',
        ];
    }
}
