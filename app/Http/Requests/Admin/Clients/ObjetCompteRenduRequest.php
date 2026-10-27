<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use App\Models\ObjetCompteRendu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un objet de compte-rendu
 * (legacy `clt_objets_compte_rendu.php`).
 *
 * Le legacy n'avait qu'un seul contrôle, côté JS (`CheckForm()`) : la
 * désignation obligatoire (« Merci de saisir la désignation »). Il est repris
 * ici côté serveur, sans en inventer d'autres.
 *
 * L'unicité par client est en revanche ajoutée : elle existait déjà en base
 * (contrainte legacy `uq_id_client_fk_designation`) mais sans contrôle
 * applicatif, donc un doublon produisait une erreur SQL brute plutôt qu'un
 * message de formulaire.
 *
 * Le client de rattachement n'est jamais accepté depuis le formulaire : il est
 * imposé par la route imbriquée, comme le legacy le forçait depuis la session.
 */
class ObjetCompteRenduRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');
        $clientId = $client instanceof Client ? $client->id : 0;

        $objetCompteRendu = $this->route('objet_compte_rendu');

        return [
            'libelle' => [
                'required',
                'string',
                'max:255',
                Rule::unique('objets_compte_rendu', 'libelle')
                    ->where('client_id', $clientId)
                    ->ignore($objetCompteRendu instanceof ObjetCompteRendu ? $objetCompteRendu->id : null),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'libelle' => '« désignation »',
        ];
    }
}
