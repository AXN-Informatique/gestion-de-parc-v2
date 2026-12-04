<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ModeEnvoiCompteRendu;
use App\Models\Concerns\Authorable;
use Database\Factories\ContratMaintenanceFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Contrat de maintenance souscrit par un client (legacy
 * `t90_contrat_maintenance`).
 *
 * Un contrat vend un forfait horaire mensuel (`duree_forfait_minutes`), consommé
 * par les interventions qui lui sont rattachées. Le solde qui en résulte est
 * historisé mois par mois dans `historiques_solde_contrat_maintenance`.
 *
 * **Aucun calcul de solde ici.** Le legacy avait deux moteurs de calcul
 * divergents (`suivi_cm_a_la_date_du_jour.php`, ad hoc et non persisté, vs
 * `inc/fonctions_calcul_synthese.php`, centralisé et persistant) ; la version
 * Laravel n'en a qu'un, le service
 * App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance. Ce modèle
 * et celui de l'historique se limitent au stockage et aux relations.
 *
 * Pas de statut actif/inactif ni de suppression : le legacy n'en a jamais eu sur
 * un contrat, la fin de vie passe par `etat_id` (famille
 * `etat_contrat_maintenance`) et par `date_fin`.
 *
 * @property int $id
 * @property int $client_id
 * @property string $numero_contrat
 * @property string|null $intitule
 * @property Carbon $date_debut
 * @property int $duree_mois
 * @property Carbon $date_fin
 * @property int $type_id
 * @property int $etat_id
 * @property string|null $commentaire_contractuel
 * @property string|null $commentaire_interne
 * @property string|null $email_envoi_compte_rendu
 * @property int $duree_forfait_minutes
 * @property numeric|null $prix_unitaire_ht
 * @property numeric|null $prix_forfait
 * @property numeric|null $prix_heure_hors_forfait
 * @property int|null $periodicite_id
 * @property int|null $paiement_id
 * @property int $depassement_autorise_minutes
 * @property bool $est_plafonne
 * @property int $plafond_minutes
 * @property int $solde_initial_minutes
 * @property ModeEnvoiCompteRendu|null $mode_envoi
 * @property bool $acces_telemaintenance
 * @property bool $depassement_facturable
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read EtatContratMaintenance|null $etat
 * @property-read Collection<int, HistoriqueSoldeContratMaintenance> $historiquesSolde
 * @property-read int|null $historiques_solde_count
 * @property-read Collection<int, Intervention> $interventions
 * @property-read int|null $interventions_count
 * @property-read ModePaiement|null $paiement
 * @property-read PeriodiciteContratMaintenance|null $periodicite
 * @property-read Collection<int, Site> $sites
 * @property-read int|null $sites_count
 * @property-read TypeContratMaintenance|null $type
 * @property-read User|null $updatedBy
 *
 * @method static ContratMaintenanceFactory factory($count = null, $state = [])
 * @method static Builder<static>|ContratMaintenance newModelQuery()
 * @method static Builder<static>|ContratMaintenance newQuery()
 * @method static Builder<static>|ContratMaintenance query()
 * @method static Builder<static>|ContratMaintenance whereAccesTelemaintenance($value)
 * @method static Builder<static>|ContratMaintenance whereClientId($value)
 * @method static Builder<static>|ContratMaintenance whereCommentaireContractuel($value)
 * @method static Builder<static>|ContratMaintenance whereCommentaireInterne($value)
 * @method static Builder<static>|ContratMaintenance whereCreatedAt($value)
 * @method static Builder<static>|ContratMaintenance whereCreatedBy($value)
 * @method static Builder<static>|ContratMaintenance whereDateDebut($value)
 * @method static Builder<static>|ContratMaintenance whereDateFin($value)
 * @method static Builder<static>|ContratMaintenance whereDepassementAutoriseMinutes($value)
 * @method static Builder<static>|ContratMaintenance whereDepassementFacturable($value)
 * @method static Builder<static>|ContratMaintenance whereDureeForfaitMinutes($value)
 * @method static Builder<static>|ContratMaintenance whereDureeMois($value)
 * @method static Builder<static>|ContratMaintenance whereEmailEnvoiCompteRendu($value)
 * @method static Builder<static>|ContratMaintenance whereEstPlafonne($value)
 * @method static Builder<static>|ContratMaintenance whereEtatId($value)
 * @method static Builder<static>|ContratMaintenance whereId($value)
 * @method static Builder<static>|ContratMaintenance whereIntitule($value)
 * @method static Builder<static>|ContratMaintenance whereModeEnvoi($value)
 * @method static Builder<static>|ContratMaintenance whereNumeroContrat($value)
 * @method static Builder<static>|ContratMaintenance wherePaiementId($value)
 * @method static Builder<static>|ContratMaintenance wherePeriodiciteId($value)
 * @method static Builder<static>|ContratMaintenance wherePlafondMinutes($value)
 * @method static Builder<static>|ContratMaintenance wherePrixForfait($value)
 * @method static Builder<static>|ContratMaintenance wherePrixHeureHorsForfait($value)
 * @method static Builder<static>|ContratMaintenance wherePrixUnitaireHt($value)
 * @method static Builder<static>|ContratMaintenance whereSoldeInitialMinutes($value)
 * @method static Builder<static>|ContratMaintenance whereTypeId($value)
 * @method static Builder<static>|ContratMaintenance whereUpdatedAt($value)
 * @method static Builder<static>|ContratMaintenance whereUpdatedBy($value)
 *
 * @mixin Model
 * @mixin IdeHelperContratMaintenance
 */
class ContratMaintenance extends Model
{
    /** @use HasFactory<ContratMaintenanceFactory> */
    use Authorable;

    use HasFactory;

    /**
     * Contrat « hors CM » — convention réservée du legacy (`id_cm = 1`, numéro
     * « 100 », rattaché au compte interne « AXN Informatique »), qui sert à
     * rattacher une intervention à aucun contrat réel. Il est importé tel quel
     * par `php artisan contrats-maintenance:import` pour préserver les clés
     * étrangères, mais ne représente aucun engagement contractuel.
     *
     * Le legacy l'excluait explicitement de l'export global de situation
     * (`suivi_cm_a_la_date_du_jour.php`, `WHERE id_cm <> 1`) mais **pas** de
     * l'export mensuel (`suivi_cm_csv.php`, dont le seul filtre est
     * `date_fin >= premier jour du mois demandé`) — écart du legacy reproduit
     * tel quel, vérifié par lecture directe des deux fichiers source.
     */
    public const int ID_HORS_CM = 1;

    /** Fenêtre, en jours, d'un contrat « à renouveler » (échéance proche). */
    public const int JOURS_ECHEANCE_PROCHE = 30;

    protected $table = 'contrats_maintenance';

    protected $fillable = [
        'client_id',
        'numero_contrat',
        'intitule',
        'date_debut',
        'duree_mois',
        'date_fin',
        'type_id',
        'etat_id',
        'commentaire_contractuel',
        'commentaire_interne',
        'email_envoi_compte_rendu',
        'duree_forfait_minutes',
        'prix_unitaire_ht',
        'prix_forfait',
        'prix_heure_hors_forfait',
        'periodicite_id',
        'paiement_id',
        'depassement_autorise_minutes',
        'est_plafonne',
        'plafond_minutes',
        'solde_initial_minutes',
        'mode_envoi',
        'acces_telemaintenance',
        'depassement_facturable',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Contrats couvrant la date du jour (« actifs » : un contrat n'a pas de
     * statut actif/inactif, sa fin de vie passe par `date_fin`), hors contrat
     * « hors CM ».
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function enCours(Builder $query): void
    {
        $query
            ->whereKeyNot(self::ID_HORS_CM)
            ->where($this->qualifyColumn('date_debut'), '<=', today()->toDateString())
            ->where($this->qualifyColumn('date_fin'), '>=', today()->toDateString());
    }

    /**
     * Contrats dont la fin tombe entre aujourd'hui inclus et dans 30 jours :
     * un contrat qui se termine le jour même est encore à renouveler.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function procheEcheance(Builder $query): void
    {
        $query->whereBetween($this->qualifyColumn('date_fin'), [
            today()->toDateString(),
            today()->addDays(self::JOURS_ECHEANCE_PROCHE)->toDateString(),
        ]);
    }

    /**
     * Type de contrat — item de la famille `type_contrat_maintenance`
     * (legacy `id_type_fk`).
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TypeContratMaintenance::class, 'type_id');
    }

    /**
     * État du contrat — item de la famille `etat_contrat_maintenance`
     * (legacy `id_etat_fk`). Porte la fin de vie du contrat, à défaut d'un
     * indicateur actif/inactif.
     */
    public function etat(): BelongsTo
    {
        return $this->belongsTo(EtatContratMaintenance::class, 'etat_id');
    }

    /**
     * Périodicité de facturation — item de la famille
     * `periode_contrat_maintenance` (legacy `periodicite`).
     */
    public function periodicite(): BelongsTo
    {
        return $this->belongsTo(PeriodiciteContratMaintenance::class, 'periodicite_id');
    }

    /**
     * Mode de paiement — item de la famille `type_facturation` malgré le nom de
     * la colonne (legacy `paiement`, dont le libellé d'affichage est « Mode de
     * paiement » mais dont la requête source filtre bien sur
     * `famille = 'type_facturation'`).
     */
    public function paiement(): BelongsTo
    {
        return $this->belongsTo(ModePaiement::class, 'paiement_id');
    }

    /**
     * Sites couverts par le contrat, avec la durée de déplacement forfaitaire
     * propre à chacun (legacy `t90_17_site_cm.frais`, une durée malgré son nom).
     */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class, 'contrat_maintenance_site')
            ->withPivot('duree_deplacement_minutes');
    }

    /**
     * Historique mensuel du solde (legacy `t91_historique_solde_cm`), écrit par
     * le service de calcul de synthèse, jamais par ce modèle.
     */
    public function historiquesSolde(): HasMany
    {
        return $this->hasMany(HistoriqueSoldeContratMaintenance::class);
    }

    /**
     * Comptes-rendus d'intervention décomptés de ce contrat (legacy
     * `t96_intervention.id_cm_fk`). La contrainte de clé étrangère
     * correspondante est posée par la migration `create_interventions_tables`.
     */
    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'duree_mois' => 'integer',
            'duree_forfait_minutes' => 'integer',
            'prix_unitaire_ht' => 'decimal:2',
            'prix_forfait' => 'decimal:2',
            'prix_heure_hors_forfait' => 'decimal:2',
            'depassement_autorise_minutes' => 'integer',
            'est_plafonne' => 'boolean',
            'plafond_minutes' => 'integer',
            'solde_initial_minutes' => 'integer',
            'mode_envoi' => ModeEnvoiCompteRendu::class,
            'acces_telemaintenance' => 'boolean',
            'depassement_facturable' => 'boolean',
        ];
    }
}
