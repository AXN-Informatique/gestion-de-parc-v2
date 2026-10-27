<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un fichier joint à une demande d'intervention, déposé depuis le
 * portail client (legacy `clt_tache_fichier_pop.php`, contexte
 * `fichier_attache_a=demande`).
 *
 * Miroir de App\Http\Requests\Admin\Clients\DemandeInterventionFichierRequest :
 * mêmes règles, même limite de 20 Mo, même absence de liste blanche d'extensions
 * (les pièces jointes d'une demande sont de nature très variable — captures,
 * devis, exports, journaux…). Le contrôle d'accès, lui, ne passe pas par ce
 * FormRequest mais par la policy de la demande parente, qui vérifie qu'elle
 * appartient bien au client connecté.
 *
 * Classe distincte plutôt qu'un `extends` de la version AXN : les deux vivent
 * dans deux arborescences de requêtes séparées (Admin / EspaceClient) comme le
 * reste du projet, et rien ne garantit qu'elles resteront identiques (une
 * limite de taille plus basse côté portail public, par exemple).
 */
class DemandeInterventionFichierRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:250'],
            'fichier' => [
                $this->routeIs('*.fichiers.store') ? 'required' : 'sometimes',
                'file',
                'max:20480',
            ],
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
