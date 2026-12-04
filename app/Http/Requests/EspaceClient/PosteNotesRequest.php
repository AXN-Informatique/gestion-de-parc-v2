<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de la seule modification qu'un client apporte à un poste : « Détails / Chronologie » (legacy `t03_poste.details`, migré en `postes.notes`, cast `encrypted`).
 * Dans `clt_poste_frm.php`, c'est le seul champ saisissable par un administrateur client ; le reste est verrouillé hors profil AXN.
 * Les autres champs sont absents de ce FormRequest : jamais validés ni enregistrés, même sur POST forgé (`PostesController::update()` n'assigne que `validated()`), comme DemandeInterventionRequest.
 * L'habilitation est portée par PostePolicy::update() : `authorize()` reste à `true`, comme partout dans le projet.
 */
class PosteNotesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Colonne `text` chiffrée à l'assignation : la longueur maximale est celle d'un TEXT MySQL chiffré,
            // la valeur en clair devant rester nettement en dessous.
            'notes' => ['nullable', 'string', 'max:16000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'notes' => '« détails / chronologie »',
        ];
    }
}
