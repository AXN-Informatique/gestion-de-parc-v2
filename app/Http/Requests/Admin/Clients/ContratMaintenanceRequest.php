<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Clients;

use App\Enums\FamilleListe;
use App\Enums\ModeEnvoiCompteRendu;
use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * Validation d'un contrat de maintenance (legacy `contrat_maintenance.php`).
 *
 * Le legacy ne valide rien côté serveur : pas de `CheckForm()` bloquant, pas de
 * contrôle d'unicité sur `num_cm` (explicitement constaté dans l'analyse
 * métier), et la date de fin y est calculée en JavaScript puis acceptée telle
 * quelle. Les champs rendus obligatoires ici sont exactement ceux que le schéma
 * legacy déclare `NOT NULL` — rien de plus :
 * `id_client_fk` (imposé par la route), `num_cm`, `date_debut`, `date_fin`,
 * `duree`, `id_type_fk`, `id_etat_fk`.
 *
 * Aucune règle d'unicité sur `numero_contrat` : les données reprises en
 * contiendraient, la durcir rendrait des contrats existants non modifiables.
 *
 * `date_fin` n'est pas contrainte à `date_debut + duree_mois` : les données
 * legacy divergent de ce calcul (saisie manuelle possible), et durcir ici
 * bloquerait la modification de contrats existants.
 *
 * Les sites couverts sont validés par leur appartenance au client de la route
 * (même contrôle IDOR que PosteRequest::site_id, généralisé en Phase 7).
 */
class ContratMaintenanceRequest extends FormRequest
{
    public function rules(): array
    {
        $client = $this->route('client');
        $clientId = $client instanceof Client ? $client->id : 0;

        return [
            'numero_contrat' => ['required', 'string', 'max:20'],
            'intitule' => ['nullable', 'string', 'max:100'],

            'date_debut' => ['required', 'date'],
            'duree_mois' => ['required', 'integer', 'min:0'],
            'date_fin' => ['required', 'date'],

            'type_id' => [
                'required',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::TypeContratMaintenance->value),
            ],
            'etat_id' => [
                'required',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::EtatContratMaintenance->value),
            ],
            'periodicite_id' => [
                'nullable',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::PeriodeContratMaintenance->value),
            ],
            // Colonne `paiement_id` (nom réservé), mais famille réellement
            // référencée : `type_facturation`.
            'paiement_id' => [
                'nullable',
                'integer',
                Rule::exists('listes', 'id')->where('famille', FamilleListe::TypeFacturation->value),
            ],

            'commentaire_contractuel' => ['nullable', 'string', 'max:100'],
            'commentaire_interne' => ['nullable', 'string', 'max:100'],
            // Pas de contrainte de format : le legacy recopie ce champ tel
            // quel, jamais validé (`contrat_maintenance.php:300`), et 8
            // contrats réels y stockent plusieurs adresses séparées par des
            // virgules — une règle `email` stricte empêcherait de les
            // réenregistrer sans en détruire le contenu.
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

            'mode_envoi' => ['nullable', new Enum(ModeEnvoiCompteRendu::class)],

            'est_plafonne' => ['sometimes', 'boolean'],
            'acces_telemaintenance' => ['sometimes', 'boolean'],
            'depassement_facturable' => ['sometimes', 'boolean'],

            // Sites couverts par le contrat (bloc présent sur l'écran de
            // modification seulement) : contrôle d'appartenance au client de la
            // route, comme les contrôles IDOR généralisés en Phase 7 — un id de
            // site d'un autre client est rejeté, pas silencieusement ignoré.
            //
            // La durée de déplacement est portée par le pivot : `sites` contient
            // les sites cochés, `durees_deplacement` leur durée, indexée par id
            // de site.
            'sites' => ['sometimes', 'array'],
            'sites.*' => [
                'integer',
                Rule::exists('sites', 'id')->where('client_id', $clientId),
            ],
            'durees_deplacement' => ['sometimes', 'array'],
            'durees_deplacement.*' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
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
        ];
    }
}
