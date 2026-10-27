<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ModeEnvoiCompteRendu;
use Axn\EloquentAuthorable\AuthorableTrait;
use Axn\MediaLibraryHelpers\Models\Media;
use Database\Factories\InterventionFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;

/**
 * Compte-rendu d'intervention rattaché à une demande
 * (legacy `t96_intervention`).
 *
 * Une demande en compte zéro à N, numérotés séquentiellement en son sein
 * (`numero_sequence`, legacy `num_intervention_demande`).
 *
 * Toutes les durées sont des entiers minutes, jamais des TIME : le type TIME
 * MySQL sature à 838:59:59 et fait de l'arithmétique horaire, pas de
 * l'arithmétique de durée.
 *
 * Fichiers joints : collection media Spatie dédiée, sur son propre disque —
 * distincte de celle des demandes, les deux jeux de fichiers du legacy
 * (`_demande_intervention_fichier/` et `_intervention_fichier/`) étant
 * physiquement séparés.
 *
 * @property int $id
 * @property int $demande_intervention_id
 * @property int|null $numero_sequence
 * @property Carbon|null $date_realisation
 * @property string|null $sujet
 * @property bool $est_installation
 * @property bool $est_maintenance
 * @property bool $est_formation
 * @property int|null $client_logiciel_id
 * @property int|null $objet_compte_rendu_id
 * @property string|null $compte_rendu
 * @property int $duree_trajet_minutes
 * @property string|null $pieces_vendues
 * @property string|null $commentaire_interne
 * @property Carbon|null $date_envoi_mail
 * @property string|null $destinataires_mail
 * @property int|null $site_id
 * @property int|null $contrat_maintenance_id
 * @property bool $hors_decompte_contrat_maintenance
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read ClientLogiciel|null $clientLogiciel
 * @property-read ContratMaintenance|null $contratMaintenance
 * @property-read User|null $createdBy
 * @property-read DemandeIntervention $demandeIntervention
 * @property-read Collection<int, IntervenantIntervention> $intervenants
 * @property-read int|null $intervenants_count
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read ObjetCompteRendu|null $objetCompteRendu
 * @property-read Site|null $site
 * @property-read User|null $updatedBy
 *
 * @method static InterventionFactory factory($count = null, $state = [])
 * @method static Builder<static>|Intervention newModelQuery()
 * @method static Builder<static>|Intervention newQuery()
 * @method static Builder<static>|Intervention query()
 * @method static Builder<static>|Intervention whereClientLogicielId($value)
 * @method static Builder<static>|Intervention whereCommentaireInterne($value)
 * @method static Builder<static>|Intervention whereCompteRendu($value)
 * @method static Builder<static>|Intervention whereContratMaintenanceId($value)
 * @method static Builder<static>|Intervention whereCreatedAt($value)
 * @method static Builder<static>|Intervention whereCreatedBy($value)
 * @method static Builder<static>|Intervention whereDateEnvoiMail($value)
 * @method static Builder<static>|Intervention whereDateRealisation($value)
 * @method static Builder<static>|Intervention whereDemandeInterventionId($value)
 * @method static Builder<static>|Intervention whereDestinatairesMail($value)
 * @method static Builder<static>|Intervention whereDureeTrajetMinutes($value)
 * @method static Builder<static>|Intervention whereEstFormation($value)
 * @method static Builder<static>|Intervention whereEstInstallation($value)
 * @method static Builder<static>|Intervention whereEstMaintenance($value)
 * @method static Builder<static>|Intervention whereHorsDecompteContratMaintenance($value)
 * @method static Builder<static>|Intervention whereId($value)
 * @method static Builder<static>|Intervention whereNumeroSequence($value)
 * @method static Builder<static>|Intervention whereObjetCompteRenduId($value)
 * @method static Builder<static>|Intervention wherePiecesVendues($value)
 * @method static Builder<static>|Intervention whereSiteId($value)
 * @method static Builder<static>|Intervention whereSujet($value)
 * @method static Builder<static>|Intervention whereUpdatedAt($value)
 * @method static Builder<static>|Intervention whereUpdatedBy($value)
 *
 * @mixin Model
 * @mixin IdeHelperIntervention
 */
class Intervention extends Model implements HasMedia
{
    /** @use HasFactory<InterventionFactory> */
    use AuthorableTrait;

    use HasFactory;
    use InteractsWithMedia;

    /**
     * Collection media des fichiers joints (legacy `t96_01_fichiers_joints`).
     */
    public const COLLECTION_FICHIERS_JOINTS = 'fichiers-joints';

    protected $fillable = [
        'demande_intervention_id',
        'numero_sequence',
        'date_realisation',
        'sujet',
        'est_installation',
        'est_maintenance',
        'est_formation',
        'client_logiciel_id',
        'objet_compte_rendu_id',
        'compte_rendu',
        'duree_trajet_minutes',
        'pieces_vendues',
        'commentaire_interne',
        'date_envoi_mail',
        'destinataires_mail',
        'site_id',
        'contrat_maintenance_id',
        'hors_decompte_contrat_maintenance',
    ];

    /**
     * Résout le garde d'authentification à chaque appel.
     *
     * Même contournement que App\Models\ModeleReferentiel : le cache statique du
     * garde dans axn/laravel-eloquent-authorable survit à la reconstruction du
     * conteneur applicatif.
     */
    protected function getAuthInstance(): ?SessionGuard
    {
        $guard = app('auth')->guard($this->getGuardName());

        return $guard instanceof SessionGuard ? $guard : null;
    }

    /**
     * Collection unique de documents attachés au compte-rendu.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_FICHIERS_JOINTS)
            ->useDisk('interventions-fichiers');
    }

    public function demandeIntervention(): BelongsTo
    {
        return $this->belongsTo(DemandeIntervention::class);
    }

    /**
     * Licence logicielle du client concernée, renseignée quand le sujet est
     * « Logiciel » (legacy `id_client_logiciel_fk`).
     *
     * Chargée avec `withTrashed()` : l'archivage d'une licence ne doit pas
     * effacer rétroactivement celle désignée par un compte-rendu déjà enregistré
     * (RT-4d, même principe que `DemandeIntervention::elementable()`).
     */
    public function clientLogiciel(): BelongsTo
    {
        return $this->belongsTo(ClientLogiciel::class)->withTrashed();
    }

    /**
     * Objet de compte-rendu du référentiel client
     * (legacy `id_objet_compte_rendu_fk`).
     *
     * Chargée avec `withTrashed()` : même principe que `clientLogiciel()`
     * ci-dessus, un objet archivé reste affiché par les comptes-rendus qui le
     * désignent (RT-4d).
     */
    public function objetCompteRendu(): BelongsTo
    {
        return $this->belongsTo(ObjetCompteRendu::class)->withTrashed();
    }

    /**
     * Site (établissement) où l'intervention a eu lieu (legacy `id_site_fk`).
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Contrat de maintenance sur lequel le temps est décompté
     * (legacy `id_cm_fk`).
     *
     * Inverse de ContratMaintenance::interventions(). Nullable : une
     * intervention peut parfaitement être hors contrat.
     */
    public function contratMaintenance(): BelongsTo
    {
        return $this->belongsTo(ContratMaintenance::class);
    }

    /**
     * Lignes de saisie de temps, une par intervenant AXN affecté
     * (legacy `t97_intervenant_tache`).
     */
    public function intervenants(): HasMany
    {
        return $this->hasMany(IntervenantIntervention::class);
    }

    /**
     * Fichiers joints du compte-rendu, du plus ancien au plus récent.
     */
    public function fichiersJoints(): MediaCollection
    {
        return $this->getMedia(self::COLLECTION_FICHIERS_JOINTS)
            ->sortBy('created_at')
            ->values();
    }

    /**
     * Durée totale de l'intervention, en minutes (legacy `temps_intervention`,
     * colonne TIME commentée « inclus le temps trajet »).
     *
     * Somme des temps de tous les intervenants (bureau + site) plus le temps de
     * trajet, qui est saisi une seule fois pour l'intervention et non par
     * intervenant.
     *
     * Ce total n'est délibérément PAS une colonne stockée, contrairement au
     * legacy : celui-ci ne le recalculait qu'à la suppression d'un intervenant
     * (`clt_tache.php`), donc toute autre modification des temps le laissait
     * périmé — exactement le défaut de `fiche_complete` corrigé en Phase 3 par
     * Poste::ficheComplete(). Le calcul vit ici, en un point unique.
     *
     * Les valeurs négatives sont légitimes et conservées : le legacy gère
     * explicitement des temps négatifs pour les régularisations.
     */
    public function dureeTotaleMinutes(): int
    {
        $tempsIntervenants = $this->intervenants
            ->sum(fn (IntervenantIntervention $ligne): int => $ligne->dureeMinutes());

        return (int) $tempsIntervenants + $this->duree_trajet_minutes;
    }

    /**
     * Mode d'envoi de la fiche de compte-rendu applicable à cette intervention.
     *
     * Le mode est porté par le contrat de maintenance (`mode_envoi`). Hors
     * contrat — aucun contrat rattaché, ou intervention explicitement sortie du
     * décompte — la pièce jointe est le défaut : il n'y a pas de contrat vers
     * lequel renvoyer, et le legacy joignait de toute façon systématiquement le
     * PDF (`clt_tache_mail.php`).
     */
    public function modeEnvoiCompteRendu(): ModeEnvoiCompteRendu
    {
        if ($this->hors_decompte_contrat_maintenance) {
            return ModeEnvoiCompteRendu::PieceJointe;
        }

        return $this->contratMaintenance?->mode_envoi ?? ModeEnvoiCompteRendu::PieceJointe;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'est_installation' => 'boolean',
            'est_maintenance' => 'boolean',
            'est_formation' => 'boolean',
            'hors_decompte_contrat_maintenance' => 'boolean',
            'date_realisation' => 'date',
            'date_envoi_mail' => 'date',
            'numero_sequence' => 'integer',
            'duree_trajet_minutes' => 'integer',
        ];
    }
}
