<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une fiche client (legacy `clt.php`).
 *
 * Le legacy ne validait rien côté serveur : seul un `CheckForm()` JavaScript
 * bloquait la soumission, contournable par un POST direct. Les règles ci-dessous
 * reprennent exactement ses contrôles :
 *  - raison sociale obligatoire ;
 *  - login utilisateur obligatoire et unique tous clients confondus ;
 *  - mot de passe utilisateur obligatoire (à la création seulement ici, cf. plus bas) ;
 *  - si `est_complexe` : login administrateur obligatoire, unique et différent du
 *    login utilisateur, mot de passe administrateur obligatoire, mail
 *    administrateur obligatoire et de format valide.
 *
 * Écart assumé : les mots de passe sont « sometimes » en modification (laisser le
 * champ vide conserve le mot de passe existant), là où le legacy réaffichait puis
 * réenregistrait systématiquement la valeur déchiffrée. Le tri du champ vide est
 * fait par le contrôleur, pas ici.
 */
class ClientRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');

        return self::regles($client instanceof Client ? $client : null, $this->boolean('est_complexe'));
    }

    /**
     * Règles d'une fiche client, partagées avec la modale d'ajout
     * (App\Livewire\AjoutClientModal) : `$client` vaut null à la création.
     *
     * @return array<string, mixed>
     */
    public static function regles(?Client $client, bool $complexe): array
    {
        $creation = $client === null;

        return [
            'code_prospect' => ['nullable', 'string', 'max:255'],
            'raison_sociale' => ['required', 'string', 'max:100'],
            'adresse' => ['nullable', 'string', 'max:100'],
            'code_postal' => ['nullable', 'string', 'max:5'],
            'ville' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:10'],
            'fax' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:100'],
            'site_web' => ['nullable', 'string', 'max:100'],
            'email_complementaire' => ['nullable', 'email', 'max:255'],

            'identifiant_connexion' => [
                'required',
                'string',
                'max:20',
                Rule::unique('clients', 'identifiant_connexion')->ignore($client),
            ],
            // Obligatoire à la création, facultatif ensuite : un champ laissé vide
            // en modification conserve le mot de passe actuel (retiré des données
            // par le contrôleur).
            'mot_de_passe' => [
                $creation ? 'required' : 'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'est_complexe' => ['sometimes', 'boolean'],

            'identifiant_connexion_administrateur' => [
                $complexe ? 'required' : 'nullable',
                'string',
                'max:20',
                'different:identifiant_connexion',
                Rule::unique('clients', 'identifiant_connexion_administrateur')->ignore($client),
            ],
            'mot_de_passe_administrateur' => [
                $complexe && $creation ? 'required' : 'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
            'email_administrateur' => [
                $complexe ? 'required' : 'nullable',
                'email',
                'max:100',
            ],

            'intervenant_validateur_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'date_validation' => ['nullable', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Une case à cocher décochée n'est pas transmise.
        $this->merge([
            'est_complexe' => $this->boolean('est_complexe'),
        ]);
    }

    public function attributes(): array
    {
        return self::libelles();
    }

    /**
     * @return array<string, string>
     */
    public static function libelles(): array
    {
        return [
            'code_prospect' => '« code prospect »',
            'raison_sociale' => '« raison sociale »',
            'adresse' => '« adresse »',
            'code_postal' => '« code postal »',
            'ville' => '« ville »',
            'telephone' => '« téléphone »',
            'fax' => '« fax »',
            'email' => '« e-mail »',
            'site_web' => '« site internet »',
            'email_complementaire' => '« e-mail complémentaire »',
            'identifiant_connexion' => '« identifiant de connexion »',
            'mot_de_passe' => '« mot de passe »',
            'est_complexe' => '« mode d’utilisation »',
            'identifiant_connexion_administrateur' => '« identifiant de connexion administrateur »',
            'mot_de_passe_administrateur' => '« mot de passe administrateur »',
            'email_administrateur' => '« e-mail administrateur »',
            'intervenant_validateur_id' => '« intervenant validateur »',
            'date_validation' => '« date de validation »',
        ];
    }
}
