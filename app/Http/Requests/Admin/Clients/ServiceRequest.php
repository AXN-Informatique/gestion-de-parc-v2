<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un service interne (legacy `clt_service.php` / `clt_service_pop.php`).
 *
 * Le legacy n'avait aucune validation serveur : seul un `CheckForm()` JavaScript
 * imposait le nom du service (« Merci de saisir le nom du service »). Le client
 * de rattachement n'est pas validé ici : il est imposé par la route imbriquée,
 * comme le legacy l'imposait depuis la session.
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
