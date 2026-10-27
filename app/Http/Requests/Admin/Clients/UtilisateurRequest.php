<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un utilisateur de l'annuaire (legacy `clt_utilisateur.php`).
 *
 * Contrôle unique du legacy, côté JavaScript seulement : nom obligatoire
 * (« Merci de saisir le nom de l'utilisateur »). Le client de rattachement est
 * imposé par la route imbriquée ; le service, lui, doit appartenir à ce client.
 */
class UtilisateurRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');

        return [
            'service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where(
                    'client_id',
                    $client instanceof Client ? $client->id : 0,
                ),
            ],
            'nom' => ['required', 'string', 'max:50'],
            'prenom' => ['nullable', 'string', 'max:50'],
            'telephone' => ['nullable', 'string', 'max:10'],
            'fax' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:100'],

            'identifiant_session' => ['nullable', 'string', 'max:50'],
            'mot_de_passe_session' => ['nullable', 'string', 'max:65535'],

            'email_messagerie' => ['nullable', 'email', 'max:250'],
            'identifiant_messagerie' => ['nullable', 'string', 'max:250'],
            'mot_de_passe_messagerie' => ['nullable', 'string', 'max:65535'],
            'alias_messagerie' => ['nullable', 'string', 'max:65535'],
            'redirections_messagerie' => ['nullable', 'string', 'max:65535'],

            'notes' => ['nullable', 'string', 'max:65535'],
            'notes_messagerie' => ['nullable', 'string', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'service_id' => $this->filled('service_id') ? $this->input('service_id') : null,
        ]);
    }

    public function attributes(): array
    {
        return [
            'service_id' => '« service »',
            'nom' => '« nom »',
            'prenom' => '« prénom »',
            'telephone' => '« téléphone »',
            'fax' => '« fax »',
            'email' => '« e-mail »',
            'identifiant_session' => '« identifiant de session »',
            'mot_de_passe_session' => '« mot de passe de session »',
            'email_messagerie' => '« adresse de messagerie »',
            'identifiant_messagerie' => '« identifiant de messagerie »',
            'mot_de_passe_messagerie' => '« mot de passe de messagerie »',
            'alias_messagerie' => '« alias »',
            'redirections_messagerie' => '« redirections »',
            'notes' => '« commentaire »',
            'notes_messagerie' => '« commentaire messagerie »',
        ];
    }
}
