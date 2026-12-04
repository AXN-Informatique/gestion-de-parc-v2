<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de l'ajout d'éléments télécom (legacy `clt_element_telecom.php`).
 *
 * Plusieurs désignations peuvent être créées d'un coup (`libelles[]`). Le client de
 * rattachement est imposé par la route imbriquée. Chaque désignation est unique
 * pour un client (comparaison insensible à la casse, selon la collation).
 */
class ElementTelecomRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');
        $clientId = $client instanceof Client ? $client->id : $client;

        return [
            'libelles' => ['required', 'array', 'min:1'],
            'libelles.*' => [
                'required',
                'string',
                'max:255',
                'distinct:ignore_case',
                Rule::unique('elements_telecom', 'libelle')->where('client_id', $clientId),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'libelles' => '« éléments télécom »',
            'libelles.*' => '« désignation »',
        ];
    }

    public function messages(): array
    {
        return [
            'libelles.required' => 'Saisissez au moins un élément télécom.',
            'libelles.*.unique' => 'L’élément télécom « :input » existe déjà pour ce client.',
            'libelles.*.distinct' => 'L’élément télécom « :input » est saisi plusieurs fois.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'libelles' => collect((array) $this->input('libelles', []))
                ->filter(fn (mixed $libelle): bool => \is_string($libelle))
                ->map(fn (string $libelle): string => trim($libelle))
                ->filter(fn (string $libelle): bool => $libelle !== '')
                ->values()
                ->all(),
        ]);
    }
}
