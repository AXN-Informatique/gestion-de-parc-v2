<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use App\Rules\FichierJointAutorise;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un fichier joint à une demande d'intervention, déposé depuis le
 * portail client (legacy `clt_tache_fichier_pop.php`, contexte
 * `fichier_attache_a=demande`).
 *
 * Miroir de App\Http\Requests\Admin\Clients\DemandeInterventionFichierRequest : mêmes règles, même limite de 20 Mo, pas de liste blanche d'extensions (pièces très variables : captures, devis, exports, journaux…), seulement la liste noire de App\Rules\FichierJointAutorise. L'accès passe par la policy de la demande parente, pas par ce FormRequest.
 * Classe distincte (arborescences Admin / EspaceClient séparées) : elles peuvent diverger, par exemple une limite de taille plus basse côté portail.
 */
class DemandeInterventionFichierRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:250'],
            'fichier' => FichierJointAutorise::regles($this->routeIs('*.fichiers.store') ? 'required' : 'sometimes'),
        ];
    }

    public function attributes(): array
    {
        return [
            'titre' => '« titre du document »',
            'fichier' => '« fichier »',
        ];
    }
}
