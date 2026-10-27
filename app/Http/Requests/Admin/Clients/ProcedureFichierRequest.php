<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un fichier joint à une procédure
 * (legacy `procedure_fichier_pop.php`).
 *
 * Le legacy ne contrôlait que le titre, et uniquement côté JS (`CheckForm()`) —
 * un POST forgé pouvait enregistrer un titre vide. Le contrôle passe côté
 * serveur ici.
 *
 * Le fichier n'est obligatoire qu'à la création : le legacy permettait déjà de
 * ne modifier que le titre, le remplacement du binaire étant optionnel
 * (`$_FILES["nom_fichier"]["name"]` non vide).
 *
 * **Écart assumé** : le legacy n'imposait aucune limite de taille ni whitelist
 * d'extension/type MIME avant de copier le fichier sur le disque. Une limite de
 * 20 Mo est posée ici (`max:20480`, en kilo-octets), sans whitelist de type —
 * les documents attachés sont de nature très variable (captures, exports,
 * archives, PDF...) et une whitelist trop étroite casserait des usages réels.
 * C'est une amélioration délibérée, pas une reprise à l'identique ; la valeur
 * reste à confronter à `upload_max_filesize`/`post_max_size` côté serveur.
 */
class ProcedureFichierRequest extends FormRequest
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
