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
 * Le legacy n'avait qu'un contrôle JS (`CheckForm()`) : la désignation obligatoire, repris côté serveur.
 * Unicité par client ajoutée : la contrainte `uq_id_client_fk_designation` existait en base sans contrôle applicatif (erreur SQL brute sur doublon).
 * Le client vient de la route imbriquée, jamais du formulaire.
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
