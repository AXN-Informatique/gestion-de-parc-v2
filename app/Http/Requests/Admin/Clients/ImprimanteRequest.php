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
 * Le legacy n'avait aucune validation serveur : seul un `CheckForm()` JavaScript
 * imposait le nom de l'imprimante. Tous les autres champs restent facultatifs,
 * une fiche incomplète étant un état normal du legacy. Le client de rattachement
 * n'est pas validé ici : il est imposé par la route imbriquée ; le site, lui,
 * doit appartenir à ce client (même contrôle que `PosteRequest::site_id`).
 *
 * Les commentaires ne sont pas chiffrés ici : le cast `encrypted` du modèle s'en
 * charge à l'assignation.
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
