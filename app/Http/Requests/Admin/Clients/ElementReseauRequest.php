<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un élément réseau (legacy `clt_element_reseau.php`).
 *
 * Le legacy n'imposait que le libellé (`CheckForm()` JavaScript). L'adresse IP, saisie en quatre octets, est ici un champ unique validé par la règle `ip`. Le client vient de la route imbriquée.
 * Les caractéristiques sont chiffrées par le cast `encrypted` du modèle.
 */
class ElementReseauRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'libelle' => ['required', 'string', 'max:100'],
            'caracteristiques' => ['nullable', 'string'],
            'adresse_ip' => ['nullable', 'ip'],
        ];
    }

    public function attributes(): array
    {
        return [
            'libelle' => '« libellé de l’élément »',
            'caracteristiques' => '« caractéristiques »',
            'adresse_ip' => '« adresse IP »',
        ];
    }
}
