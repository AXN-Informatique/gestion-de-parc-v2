<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un compte-rendu d'intervention (legacy `clt_tache.php`,
 * fonction JS `CheckForm2()`).
 *
 * Le legacy ne contrôlait qu'une seule chose, côté JavaScript : la date de
 * réalisation, obligatoire et au format jj/mm/aaaa
 * (`CheckDate(frm2.date_realisation, 'Date de réalisation', true)`). Rien
 * d'autre n'est durci ici.
 *
 * Les champs de temps par intervenant (`heure()`/`minute()` côté legacy, avec
 * minutes ≤ 59) ne sont pas validés ici : ils appartiennent aux lignes
 * `intervenants_interventions`, hors du formulaire d'intervention tant que le
 * personnel AXN n'est pas importé dans `users` (cf. la note du contrôleur).
 *
 * `date_envoi_mail` et `destinataires_mail` ne sont pas acceptés depuis le
 * formulaire : côté legacy, ils ne sont écrits que par l'envoi effectif de la
 * fiche par e-mail (`clt_tache_mail.php`), fonctionnalité relevant de la
 * Phase 10. Ce sont des traces d'envoi, pas des champs de saisie.
 *
 * Contrôles d'appartenance ajoutés (le legacy ne revérifiait rien côté serveur,
 * cf. les IDOR relevées dans l'analyse métier) : licence logicielle, objet de
 * compte-rendu, site et contrat de maintenance doivent appartenir au client de
 * la route.
 */
class InterventionRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');

        return self::regles($client instanceof Client ? $client->id : 0);
    }

    /**
     * Règles d'un compte-rendu, partagées avec la modale d'ajout
     * (App\Livewire\AjoutCompteRenduModal).
     *
     * @return array<string, mixed>
     */
    public static function regles(int $clientId): array
    {
        return [
            'date_realisation' => ['required', 'date'],

            // Vocabulaire fermé côté legacy (4 valeurs proposées par une liste
            // déroulante), mais stocké en texte libre varchar(20) : la longueur
            // est contrôlée, pas la valeur — les données historiques contiennent
            // aussi des variantes encodées en entités HTML.
            'sujet' => ['nullable', 'string', 'max:20'],
            'est_installation' => ['sometimes', 'boolean'],
            'est_maintenance' => ['sometimes', 'boolean'],
            'est_formation' => ['sometimes', 'boolean'],

            'client_logiciel_id' => [
                'nullable',
                'integer',
                Rule::exists('clients_logiciels', 'id')->where('client_id', $clientId),
            ],
            'objet_compte_rendu_id' => [
                'nullable',
                'integer',
                Rule::exists('objets_compte_rendu', 'id')->where('client_id', $clientId),
            ],

            'compte_rendu' => ['nullable', 'string', 'max:65535'],

            // Le temps de trajet est saisi en heures/minutes côté écran et
            // converti en minutes avant validation. Contrairement aux temps par
            // intervenant (qui acceptent des valeurs négatives pour les
            // régularisations), aucune valeur négative n'existe en base sur ce
            // champ : la borne basse est donc posée à 0.
            'duree_trajet_minutes' => ['nullable', 'integer', 'min:0'],

            'pieces_vendues' => ['nullable', 'string', 'max:250'],
            'commentaire_interne' => ['nullable', 'string', 'max:65535'],

            'site_id' => [
                'nullable',
                'integer',
                Rule::exists('sites', 'id')->where('client_id', $clientId),
            ],

            // Le contrat imputé doit appartenir au client de la route, comme les
            // autres FK de ce formulaire : sans cette règle, un id posté pouvait
            // décompter du temps sur le contrat d'un autre client. Règle laissée
            // en attente par la Phase 7 (la table n'existait qu'en Phase 8, qui a
            // posé la clé étrangère), complétée ici.
            'contrat_maintenance_id' => [
                'nullable',
                'integer',
                Rule::exists('contrats_maintenance', 'id')->where('client_id', $clientId),
            ],
            'hors_decompte_contrat_maintenance' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normaliser($this->all()));
    }

    /**
     * Valeurs vides ramenées à null (listes), à 0 (temps de trajet) ou à un
     * booléen (cases à cocher), comme le formulaire les transmet.
     *
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    public static function normaliser(array $donnees): array
    {
        $rempli = fn (string $cle): bool => isset($donnees[$cle]) && $donnees[$cle] !== '' && $donnees[$cle] !== [];
        $booleen = fn (string $cle): bool => filter_var($donnees[$cle] ?? false, FILTER_VALIDATE_BOOLEAN);

        return array_merge($donnees, [
            'sujet' => $rempli('sujet') ? $donnees['sujet'] : null,
            'client_logiciel_id' => $rempli('client_logiciel_id') ? $donnees['client_logiciel_id'] : null,
            'objet_compte_rendu_id' => $rempli('objet_compte_rendu_id') ? $donnees['objet_compte_rendu_id'] : null,
            'site_id' => $rempli('site_id') ? $donnees['site_id'] : null,
            'contrat_maintenance_id' => $rempli('contrat_maintenance_id') ? $donnees['contrat_maintenance_id'] : null,
            'duree_trajet_minutes' => $rempli('duree_trajet_minutes') ? $donnees['duree_trajet_minutes'] : 0,
            'est_installation' => $booleen('est_installation'),
            'est_maintenance' => $booleen('est_maintenance'),
            'est_formation' => $booleen('est_formation'),
            'hors_decompte_contrat_maintenance' => $booleen('hors_decompte_contrat_maintenance'),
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
            'date_realisation' => '« date de réalisation »',
            'sujet' => '« sujet »',
            'est_installation' => '« installation »',
            'est_maintenance' => '« maintenance »',
            'est_formation' => '« formation »',
            'client_logiciel_id' => '« logiciel concerné »',
            'objet_compte_rendu_id' => '« objet de compte-rendu »',
            'compte_rendu' => '« compte-rendu »',
            'duree_trajet_minutes' => '« temps de trajet »',
            'pieces_vendues' => '« pièces de vente »',
            'commentaire_interne' => '« commentaire interne AXN »',
            'site_id' => '« site d’intervention »',
            'contrat_maintenance_id' => '« contrat de maintenance »',
            'hors_decompte_contrat_maintenance' => '« hors décompte du contrat »',
        ];
    }
}
