<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Enums\FamilleListe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une licence logicielle d'un client (legacy `clt_logiciel.php`).
 *
 * Le legacy ne contrôlait côté client que la validité de la date d'achat si elle
 * était renseignée (`CheckDate`) — le contrôle sur le logiciel sélectionné
 * existait mais était commenté. Il est rétabli ici : une licence sans logiciel
 * n'a aucun sens et la colonne est NOT NULL (0 ligne à NULL en données).
 *
 * Le client de rattachement n'est jamais accepté depuis le formulaire : il est
 * imposé par la route imbriquée, comme le legacy le forçait depuis la session.
 */
class ClientLogicielRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'logiciel_id' => [
                'required',
                'integer',
                'exists:logiciels,id',
            ],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'date_achat' => ['nullable', 'date'],
            'type_licence_id' => [
                'nullable',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::TypeLicence->value),
            ],
            'nombre_licences' => ['nullable', 'integer', 'min:0'],
            'commentaires' => ['nullable', 'string', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'type_licence_id' => $this->filled('type_licence_id') ? $this->input('type_licence_id') : null,
            'nombre_licences' => $this->filled('nombre_licences') ? $this->input('nombre_licences') : null,
            'date_achat' => $this->filled('date_achat') ? $this->input('date_achat') : null,
        ]);
    }

    public function attributes(): array
    {
        return [
            'logiciel_id' => '« logiciel »',
            'numero_serie' => '« n° de série »',
            'date_achat' => '« date d’achat »',
            'type_licence_id' => '« type de licence »',
            'nombre_licences' => '« nombre de licences »',
            'commentaires' => '« commentaires AXN »',
        ];
    }
}
