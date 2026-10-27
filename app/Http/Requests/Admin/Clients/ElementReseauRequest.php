<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un élément réseau (legacy `clt_element_reseau.php`).
 *
 * Le legacy n'avait aucune validation serveur : seul un `CheckForm()` JavaScript
 * imposait le libellé de l'élément. L'adresse IP, saisie côté legacy en quatre
 * octets séparés puis recomposée, est ici un champ unique validé par la règle
 * Laravel `ip`. Le client de rattachement est imposé par la route imbriquée.
 *
 * Les caractéristiques ne sont pas chiffrées ici : le cast `encrypted` du modèle
 * s'en charge à l'assignation.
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
