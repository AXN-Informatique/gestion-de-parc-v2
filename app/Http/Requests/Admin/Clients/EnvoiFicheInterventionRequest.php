<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validation du formulaire d'envoi d'une fiche d'intervention par e-mail
 * (legacy `clt_tache_mail.php`, qui ne validait rien du tout).
 *
 * Deux sources de destinataires, comme le legacy : la liste déroulante des
 * utilisateurs actifs du client (adresses issues de la base) et un champ texte
 * libre au format « Prénom NOM <adresse@exemple.fr> », séparé par des virgules
 * et/ou des points-virgules. Les deux sont fusionnées ici, et au moins une
 * adresse est exigée — le legacy laissait partir un mail sans destinataire.
 *
 * Les adresses saisies librement sont réellement contrôlées : une entrée mal
 * formée fait échouer le formulaire plutôt que de produire un envoi partiel.
 */
class EnvoiFicheInterventionRequest extends FormRequest
{
    /**
     * Séparateurs acceptés dans le champ libre (legacy `multi_explode`).
     */
    private const array SEPARATEURS = [',', ';'];

    public function rules(): array
    {
        return [
            // Champ libre : le format « Nom <adresse> » interdit une règle
            // `email` directe, le contrôle se fait adresse par adresse
            // dans after().
            'destinataires' => ['nullable', 'string', 'max:2000'],

            // Adresses issues de la liste déroulante, sous leur forme
            // « Prénom NOM <adresse> » elles aussi.
            'destinataires_utilisateurs' => ['nullable', 'array'],
            'destinataires_utilisateurs.*' => ['string', 'max:250'],

            'objet' => ['required', 'string', 'max:250'],
            'message' => ['required', 'string', 'max:65535'],

            'copie_expediteur' => ['sometimes', 'boolean'],

            // Fichiers joints cochés : le contrôleur les réduit ensuite à ceux
            // réellement rattachés aux comptes-rendus concernés.
            'fichiers' => ['nullable', 'array'],
            'fichiers.*' => ['integer'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'copie_expediteur' => $this->boolean('copie_expediteur'),
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $entrees = $this->entreesDestinataires();

                if ($entrees === []) {
                    $validator->errors()->add(
                        'destinataires',
                        'Merci d’indiquer au moins un destinataire.'
                    );

                    return;
                }

                foreach ($entrees as $entree) {
                    if (! filter_var($this->adresse($entree), FILTER_VALIDATE_EMAIL)) {
                        $validator->errors()->add(
                            'destinataires',
                            'L’adresse e-mail « '.$entree.' » n’est pas valide.'
                        );
                    }
                }
            },
        ];
    }

    /**
     * Destinataires prêts à l'envoi : adresse et nom d'affichage éventuel.
     *
     * @return array<int, array{email: string, nom: string|null}>
     */
    public function destinatairesNormalises(): array
    {
        $destinataires = [];

        foreach ($this->entreesDestinataires() as $entree) {
            $email = $this->adresse($entree);

            $destinataires[$email] = [
                'email' => $email,
                'nom' => $this->nom($entree),
            ];
        }

        return array_values($destinataires);
    }

    /**
     * Destinataires tels qu'historisés sur les comptes-rendus
     * (legacy `destinataires_mail`, qui stockait la saisie brute).
     */
    public function destinatairesTexte(): string
    {
        return implode(', ', $this->entreesDestinataires());
    }

    /**
     * Entrées destinataires fusionnées (liste déroulante + champ libre),
     * dédoublonnées et nettoyées.
     *
     * @return array<int, string>
     */
    private function entreesDestinataires(): array
    {
        $libres = str_replace(self::SEPARATEURS, ';', (string) $this->input('destinataires'));

        $entrees = array_merge(
            (array) $this->input('destinataires_utilisateurs', []),
            explode(';', $libres),
        );

        $entrees = array_map(fn ($entree): string => trim((string) $entree), $entrees);

        return array_values(array_unique(array_filter($entrees, fn (string $entree): bool => $entree !== '')));
    }

    /**
     * Adresse contenue dans une entrée « Prénom NOM <adresse> », ou l'entrée
     * elle-même quand elle est déjà une adresse nue.
     */
    private function adresse(string $entree): string
    {
        if (Str::contains($entree, ['<', '>'])) {
            return trim(Str::between($entree, '<', '>'));
        }

        return $entree;
    }

    /**
     * Nom d'affichage d'une entrée « Prénom NOM <adresse> », le cas échéant.
     */
    private function nom(string $entree): ?string
    {
        if (! Str::contains($entree, ['<', '>'])) {
            return null;
        }

        $nom = trim(Str::before($entree, '<'));

        return $nom !== '' ? $nom : null;
    }

    public function attributes(): array
    {
        return [
            'destinataires' => '« destinataires »',
            'destinataires_utilisateurs' => '« destinataires »',
            'objet' => '« objet »',
            'message' => '« message »',
            'fichiers' => '« pièces jointes »',
        ];
    }
}
