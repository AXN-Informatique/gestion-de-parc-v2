<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un service interne (legacy `clt_service.php` / `clt_service_pop.php`).
 *
 * Le legacy n'imposait que le nom du service (`CheckForm()` JavaScript). Le client vient de la route imbriquée, pas du formulaire.
 */
class ServiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => '« nom du service »',
        ];
    }
}
