<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters\Referentiel;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un élément de paramètre simple (legacy `liste.php` /
 * `liste_frm_pop.php`).
 *
 * Le legacy n'avait AUCUNE validation serveur (RT-3) : seul un `CheckForm()`
 * JavaScript contrôlait le libellé. La règle ci-dessous reprend ce seul champ
 * obligatoire, sans en ajouter (D40) : en particulier, le libellé n'est pas
 * unique, les données legacy comportant des doublons (`MGE` ×9 en marque).
 * L'ordre ne se saisit pas : il se règle par glisser-déposer dans la liste.
 */
class ParametreSimpleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'libelle' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'libelle' => '« libellé »',
        ];
    }
}
