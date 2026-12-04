<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Rules\FichierJointAutorise;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un fichier joint à un compte-rendu d'intervention
 * (legacy `clt_tache_fichier_pop.php`, contexte
 * `fichier_attache_a=intervention`).
 *
 * Mêmes règles que les fichiers joints de la demande (SuiviDemandeModal) : le legacy partageait une popup avec le même contrôle sur le titre.
 * Classes distinctes (une requête par ressource) pour pouvoir diverger.
 */
class InterventionFichierRequest extends FormRequest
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
