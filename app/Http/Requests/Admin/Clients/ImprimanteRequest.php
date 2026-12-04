<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une imprimante installée chez un client (legacy
 * `clt_imprimante.php`).
 *
 * Le legacy n'imposait que le nom (`CheckForm()` JavaScript) ; les autres champs restent facultatifs (fiche incomplète = état normal). Le client vient de la route imbriquée ; le site doit lui appartenir (comme `PosteRequest::site_id`).
 * Les commentaires sont chiffrés par le cast `encrypted` du modèle.
 */
class ImprimanteRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');
        $clientId = $client instanceof Client ? $client->id : 0;

        return [
            'nom' => ['required', 'string', 'max:100'],
            'site_id' => [
                'nullable',
                'integer',
                Rule::exists('sites', 'id')->where('client_id', $clientId),
            ],
            'modele_imprimante_id' => ['nullable', 'integer', 'exists:modeles_imprimantes,id'],
            'chemin_reseau' => ['nullable', 'string', 'max:255'],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'commentaires' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => '« nom de l’imprimante »',
            'site_id' => '« site »',
            'modele_imprimante_id' => '« modèle »',
            'chemin_reseau' => '« chemin réseau »',
            'numero_serie' => '« n° de série »',
            'commentaires' => '« commentaires »',
        ];
    }
}
