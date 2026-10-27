<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un élément télécom (legacy `clt_element_telecom.php`).
 *
 * Le legacy n'avait aucune validation serveur : seul un `CheckForm()` JavaScript
 * imposait le libellé de l'élément. Le client de rattachement est imposé par la
 * route imbriquée.
 */
class ElementTelecomRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'libelle' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'libelle' => '« libellé de l’élément »',
        ];
    }
}
