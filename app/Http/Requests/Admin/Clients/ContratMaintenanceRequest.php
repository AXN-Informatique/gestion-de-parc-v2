<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Enums\ModeEnvoiCompteRendu;
use App\Models\Client;
use App\Models\EtatContratMaintenance;
use App\Models\ModePaiement;
use App\Models\PeriodiciteContratMaintenance;
use App\Models\TypeContratMaintenance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un contrat de maintenance (legacy `contrat_maintenance.php`).
 *
 * Validation d'un contrat de maintenance (legacy `contrat_maintenance.php`, sans validation serveur : pas de `CheckForm()`, pas d'unicité sur `num_cm`, date de fin calculée en JavaScript).
 * Obligatoires : uniquement les champs `NOT NULL` du schéma legacy (`id_client_fk` imposé par la route, `num_cm`, `date_debut`, `date_fin`, `duree`, `id_type_fk`, `id_etat_fk`).
 * Pas d'unicité sur `numero_contrat`, et `date_fin` non contrainte à `date_debut + duree_mois` : les données reprises divergent, durcir bloquerait la modification de contrats existants.
 * Sites couverts validés par appartenance au client de la route (même contrôle IDOR que PosteRequest::site_id).
 * Durées saisies en heures + minutes (`<x-duree-input>`, champs `{champ}_h` / `{champ}_m`), recomposées en minutes ; un envoi direct en minutes (sans `_h`/`_m`) reste accepté.
 */
class ContratMaintenanceRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');

        return self::regles($client instanceof Client ? $client->id : 0);
    }

    /**
     * Règles d'un contrat, partagées avec la modale d'ajout
     * (App\Livewire\AjoutContratMaintenanceModal).
     *
     * @return array<string, mixed>
     */
    public static function regles(int $clientId): array
    {
        return [
            'numero_contrat' => ['required', 'string', 'max:20'],
            'intitule' => ['nullable', 'string', 'max:100'],

            'date_debut' => ['required', 'date'],
            'duree_mois' => ['required', 'integer', 'min:0'],
            'date_fin' => ['required', 'date'],

            'type_id' => [
                'required',
                'integer',
                Rule::exists(TypeContratMaintenance::class, 'id'),
            ],
            'etat_id' => [
                'required',
                'integer',
                Rule::exists(EtatContratMaintenance::class, 'id'),
            ],
            'periodicite_id' => [
                'nullable',
                'integer',
                Rule::exists(PeriodiciteContratMaintenance::class, 'id'),
            ],
            // Colonne `paiement_id` (nom réservé), mais famille réellement référencée : `type_facturation`.
            'paiement_id' => [
                'nullable',
                'integer',
                Rule::exists(ModePaiement::class, 'id'),
            ],

            'commentaire_contractuel' => ['nullable', 'string', 'max:100'],
            'commentaire_interne' => ['nullable', 'string', 'max:100'],
            // Pas de format imposé : le legacy ne valide pas ce champ (`contrat_maintenance.php:300`) et 8 contrats
            // réels y stockent plusieurs adresses séparées par des virgules ; une règle `email` empêcherait de les réenregistrer.
            'email_envoi_compte_rendu' => ['nullable', 'string', 'max:100'],

            'duree_forfait_minutes' => ['required', 'integer', 'min:0'],
            'depassement_autorise_minutes' => ['required', 'integer', 'min:0'],
            'plafond_minutes' => ['required', 'integer', 'min:0'],
            // Seul solde autorisé à être négatif : un contrat peut démarrer avec
            // une dette d'heures (223 lignes concernées côté legacy).
            'solde_initial_minutes' => ['required', 'integer'],

            'prix_unitaire_ht' => ['nullable', 'numeric', 'min:0'],
            'prix_forfait' => ['nullable', 'numeric', 'min:0'],
            'prix_heure_hors_forfait' => ['nullable', 'numeric', 'min:0'],

            'mode_envoi' => ['nullable', Rule::enum(ModeEnvoiCompteRendu::class)],

            'est_plafonne' => ['sometimes', 'boolean'],
            'acces_telemaintenance' => ['sometimes', 'boolean'],
            'depassement_facturable' => ['sometimes', 'boolean'],

            // Sites couverts (écran de modification seulement) : appartenance au client de la route (IDOR), un id d'un autre client est rejeté.
            // `sites` contient les sites cochés, `durees_deplacement` leur durée de déplacement (pivot), indexée par id de site.
            'sites' => ['sometimes', 'array'],
            'sites.*' => [
                'integer',
                Rule::exists('sites', 'id')->where('client_id', $clientId),
            ],
            'durees_deplacement' => ['sometimes', 'array'],
            'durees_deplacement.*' => ['nullable', 'integer', 'min:0'],
        ] + self::reglesSaisieHeuresMinutes();
    }

    /**
     * Durées en minutes saisies en heures + minutes par le formulaire.
     *
     * @var array<string, bool> champ => durée négative autorisée
     */
    public const array DUREES_HEURES_MINUTES = [
        'duree_forfait_minutes' => false,
        'depassement_autorise_minutes' => false,
        'plafond_minutes' => false,
        'solde_initial_minutes' => true,
    ];

    /**
     * Règles des champs heures / minutes : leur format est contrôlé ici, la
     * durée recomposée l'est ensuite par la règle du champ en minutes.
     *
     * @return array<string, list<string>>
     */
    private static function reglesSaisieHeuresMinutes(): array
    {
        $regles = [];

        foreach (self::DUREES_HEURES_MINUTES as $champ => $negatifAutorise) {
            $regles[$champ.'_h'] = ['nullable', $negatifAutorise ? 'regex:/^-?\d*$/' : 'regex:/^\d+$/'];
            $regles[$champ.'_m'] = ['nullable', 'integer', 'between:0,59'];
        }

        $regles['durees_deplacement_h'] = ['sometimes', 'array'];
        $regles['durees_deplacement_h.*'] = ['nullable', 'regex:/^\d+$/'];
        $regles['durees_deplacement_m'] = ['sometimes', 'array'];
        $regles['durees_deplacement_m.*'] = ['nullable', 'integer', 'between:0,59'];

        return $regles;
    }

    /**
     * Minutes d'une durée saisie en heures + minutes, null si une partie est
     * mal formée (la règle du champ `_h` / `_m` porte alors l'erreur).
     *
     * Le signe se saisit sur les heures : « -0 » h 15 vaut -15 minutes.
     */
    public static function minutesDepuisHeuresMinutes(mixed $heures, mixed $minutes): ?int
    {
        $heures = trim((string) $heures);
        $minutes = trim((string) $minutes);

        if (preg_match('/^-?\d*$/', $heures) !== 1 || preg_match('/^\d*$/', $minutes) !== 1) {
            return null;
        }

        $total = abs((int) $heures) * 60 + (int) $minutes;

        return str_starts_with($heures, '-') ? -$total : $total;
    }

    /**
     * Recompose en minutes les durées postées en heures + minutes.
     */
    private function recomposerDurees(): void
    {
        $durees = [];

        foreach (array_keys(self::DUREES_HEURES_MINUTES) as $champ) {
            if (! $this->has($champ.'_h') && ! $this->has($champ.'_m')) {
                continue;
            }

            $valeur = self::minutesDepuisHeuresMinutes($this->input($champ.'_h'), $this->input($champ.'_m'));

            if ($valeur !== null) {
                $durees[$champ] = $valeur;
            }
        }

        if ($this->has('durees_deplacement_h') || $this->has('durees_deplacement_m')) {
            $heures = $this->array('durees_deplacement_h');
            $minutes = $this->array('durees_deplacement_m');
            $deplacements = [];

            foreach (array_keys($heures + $minutes) as $idSite) {
                $valeur = self::minutesDepuisHeuresMinutes($heures[$idSite] ?? '', $minutes[$idSite] ?? '');

                if ($valeur !== null) {
                    $deplacements[$idSite] = $valeur;
                }
            }

            $durees['durees_deplacement'] = $deplacements;
        }

        $this->merge($durees);
    }

    protected function prepareForValidation(): void
    {
        $this->recomposerDurees();

        // Une liste déroulante laissée sur « — » poste une chaîne vide : elle
        // vaut « non renseigné », pas 0.
        $this->merge([
            'periodicite_id' => $this->filled('periodicite_id') ? $this->input('periodicite_id') : null,
            'paiement_id' => $this->filled('paiement_id') ? $this->input('paiement_id') : null,
            'mode_envoi' => $this->filled('mode_envoi') ? $this->input('mode_envoi') : null,

            // Les durées sont saisies en minutes ; un champ laissé vide vaut 0,
            // comme le legacy qui normalisait ses champs heures/minutes à « 00 ».
            'duree_forfait_minutes' => $this->filled('duree_forfait_minutes') ? $this->input('duree_forfait_minutes') : 0,
            'depassement_autorise_minutes' => $this->filled('depassement_autorise_minutes') ? $this->input('depassement_autorise_minutes') : 0,
            'plafond_minutes' => $this->filled('plafond_minutes') ? $this->input('plafond_minutes') : 0,
            'solde_initial_minutes' => $this->filled('solde_initial_minutes') ? $this->input('solde_initial_minutes') : 0,

            'est_plafonne' => $this->boolean('est_plafonne'),
            'acces_telemaintenance' => $this->boolean('acces_telemaintenance'),
            'depassement_facturable' => $this->boolean('depassement_facturable'),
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
            'numero_contrat' => '« n° de contrat »',
            'intitule' => '« intitulé »',
            'date_debut' => '« date de début »',
            'duree_mois' => '« durée »',
            'date_fin' => '« date de fin »',
            'type_id' => '« type de contrat »',
            'etat_id' => '« état »',
            'periodicite_id' => '« périodicité »',
            'paiement_id' => '« mode de paiement »',
            'commentaire_contractuel' => '« commentaire contractuel »',
            'commentaire_interne' => '« commentaire interne »',
            'email_envoi_compte_rendu' => '« e-mail d’envoi du compte-rendu »',
            'duree_forfait_minutes' => '« quantité vendue »',
            'depassement_autorise_minutes' => '« dépassement autorisé »',
            'plafond_minutes' => '« plafond »',
            'solde_initial_minutes' => '« solde initial »',
            'prix_unitaire_ht' => '« prix unitaire HT »',
            'prix_forfait' => '« prix du forfait »',
            'prix_heure_hors_forfait' => '« prix horaire hors forfait »',
            'mode_envoi' => '« mode d’envoi du suivi »',
            'est_plafonne' => '« contrat plafonné »',
            'acces_telemaintenance' => '« télémaintenance »',
            'depassement_facturable' => '« dépassement facturable »',
            'sites' => '« sites couverts »',
            'durees_deplacement' => '« durées de déplacement »',
            'duree_forfait_minutes_h' => '« forfait (heures) »',
            'duree_forfait_minutes_m' => '« forfait (minutes) »',
            'depassement_autorise_minutes_h' => '« dépassement autorisé (heures) »',
            'depassement_autorise_minutes_m' => '« dépassement autorisé (minutes) »',
            'plafond_minutes_h' => '« plafond (heures) »',
            'plafond_minutes_m' => '« plafond (minutes) »',
            'solde_initial_minutes_h' => '« solde initial (heures) »',
            'solde_initial_minutes_m' => '« solde initial (minutes) »',
            'durees_deplacement_h.*' => '« déplacement (heures) »',
            'durees_deplacement_m.*' => '« déplacement (minutes) »',
        ];
    }
}
