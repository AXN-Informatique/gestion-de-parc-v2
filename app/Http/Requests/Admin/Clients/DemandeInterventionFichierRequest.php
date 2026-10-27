<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un fichier joint à une demande d'intervention
 * (legacy `clt_tache_fichier_pop.php`, contexte `fichier_attache_a=demande`).
 *
 * Le legacy ne contrôlait que le titre, et uniquement côté JS (`CheckForm()`) —
 * un POST forgé pouvait enregistrer un titre vide. Le contrôle passe côté
 * serveur ici, exactement comme en Phase 6 pour les procédures.
 *
 * Le fichier n'est obligatoire qu'à la création : le legacy permettait déjà de
 * ne modifier que le titre, le remplacement du binaire étant optionnel.
 *
 * **Écart assumé, identique à la Phase 6** : le legacy n'imposait aucune limite
 * de taille ni whitelist d'extension avant de copier le fichier sur le disque.
 * Une limite de 20 Mo est posée ici (`max:20480`, en kilo-octets), sans
 * whitelist de type — les pièces jointes d'une intervention sont de nature très
 * variable (captures, devis, exports, journaux…).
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
