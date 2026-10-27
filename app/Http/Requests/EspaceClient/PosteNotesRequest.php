<?php

declare(strict_types=1);

namespace App\Http\Requests\EspaceClient;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation de la seule modification qu'un client peut apporter à un poste :
 * le champ « Détails / Chronologie » (legacy `t03_poste.details`, migré en
 * `postes.notes`, cast `encrypted`).
 *
 * De tous les champs de `clt_poste_frm.php`, c'est le seul que le legacy
 * laissait saisir à un administrateur client — tout le reste (nom, modèle, site,
 * service, n° de série, mot de passe BIOS, date d'achat, garantie, matériel, OS,
 * indicateur actif…) y était verrouillé hors profil AXN.
 *
 * Ces champs ne sont pas seulement absents du formulaire : ils sont absents de ce
 * FormRequest, donc jamais validés et jamais enregistrés, quoi qu'un POST forgé
 * transporte — `PostesController::update()` n'assigne que `validated()`. Même
 * parti pris que DemandeInterventionRequest (Lot 1), qui écarte les champs AXN
 * par absence de règle plutôt que par un `disabled` HTML, contournable.
 *
 * L'habilitation (administrateur client, poste de son entreprise) est portée par
 * PostePolicy::update(), appelée par le contrôleur : `authorize()` reste à `true`
 * ici, comme dans tous les FormRequest du projet.
 */
class PosteNotesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Colonne `text` en base, chiffrée à l'assignation : la longueur
            // maximale retenue est celle d'un TEXT MySQL une fois chiffré, la
            // valeur en clair devant rester nettement en dessous.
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
