<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Parameters\Referentiel;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un élément de paramètre simple (legacy `liste.php` /
 * `liste_frm_pop.php`).
 *
 * Le legacy n'avait AUCUNE validation serveur (RT-3) : seul le libellé était contrôlé en JS. Règle reprise sans ajout (D40) ; libellé non unique (doublons legacy, `MGE` ×9 en marque).
 * L'ordre se règle par glisser-déposer.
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
