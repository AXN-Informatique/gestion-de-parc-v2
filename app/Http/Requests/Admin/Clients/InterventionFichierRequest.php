<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un fichier joint à un compte-rendu d'intervention
 * (legacy `clt_tache_fichier_pop.php`, contexte
 * `fichier_attache_a=intervention`).
 *
 * Mêmes règles que les fichiers joints de la demande (SuiviDemandeModal) : le legacy partageait une
 * seule popup pour les deux contextes, avec le même unique contrôle JS sur le
 * titre. Les deux classes restent distinctes plutôt qu'une classe partagée, pour
 * suivre le découpage par ressource du projet (une requête par ressource) et
 * pouvoir diverger si les pièces jointes d'un compte-rendu prennent des règles
 * propres.
 */
class InterventionFichierRequest extends FormRequest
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
