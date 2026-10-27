<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un site (legacy `clt_site_pop.php`).
 *
 * Contrôle unique du legacy, côté JavaScript seulement : nom du site obligatoire
 * (« Merci de saisir le nom du site »). Le client de rattachement est imposé par
 * la route imbriquée.
 */
class SiteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'adresse' => ['nullable', 'string', 'max:100'],
            'code_postal' => ['nullable', 'string', 'max:10'],
            'ville' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => '« nom du site »',
            'adresse' => '« adresse »',
            'code_postal' => '« code postal »',
            'ville' => '« ville »',
        ];
    }
}
