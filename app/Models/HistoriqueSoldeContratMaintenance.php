<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\HistoriqueSoldeContratMaintenanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne mensuelle de l'historique de solde d'un contrat de maintenance
 * (legacy `t91_historique_solde_cm`).
 *
 * **Modèle de stockage pur, volontairement sans aucune logique de calcul.** Le
 * calcul du solde est porté par le seul service
 * App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance (port du
 * moteur legacy `inc/fonctions_calcul_synthese.php`), qui écrit ces lignes ; le
 * legacy dispersait ce calcul entre deux moteurs divergents, ce qui est
 * précisément ce que la version Laravel ne reproduit pas.
 *
 * Règle métier reprise du legacy : une ligne déjà écrite fait foi et n'est plus
 * recalculée — d'où une table historisée plutôt qu'un calcul à la volée.
 *
 * Pas d'AuthorableTrait, contrairement aux autres modèles du projet : ces lignes
 * ne sont pas saisies par un intervenant mais produites par le service de
 * calcul, et la table ne porte donc ni `created_by` ni `updated_by` (le trait
 * planterait sur des colonnes inexistantes). Les `timestamps` suffisent à dater
 * la dernière écriture du service.
 *
 * @property int $id
 * @property int $contrat_maintenance_id
 * @property int $solde_debut_minutes
 * @property int $excedent_facture_minutes
 * @property bool $depassement_valide
 * @property string|null $commentaire_depassement
 * @property bool $est_plafonne
 * @property int $a_reporter_minutes
 * @property Carbon $mois
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ContratMaintenance $contratMaintenance
 *
 * @method static HistoriqueSoldeContratMaintenanceFactory factory($count = null, $state = [])
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance newModelQuery()
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance newQuery()
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance query()
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereAReporterMinutes($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereCommentaireDepassement($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereContratMaintenanceId($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereCreatedAt($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereDepassementValide($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereEstPlafonne($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereExcedentFactureMinutes($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereId($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereMois($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereSoldeDebutMinutes($value)
 * @method static Builder<static>|HistoriqueSoldeContratMaintenance whereUpdatedAt($value)
 *
 * @mixin Model
 * @mixin IdeHelperHistoriqueSoldeContratMaintenance
 */
class HistoriqueSoldeContratMaintenance extends Model
{
    /** @use HasFactory<HistoriqueSoldeContratMaintenanceFactory> */
    use HasFactory;

    protected $table = 'historiques_solde_contrat_maintenance';

    protected $fillable = [
        'contrat_maintenance_id',
        'solde_debut_minutes',
        'excedent_facture_minutes',
        'depassement_valide',
        'commentaire_depassement',
        'est_plafonne',
        'a_reporter_minutes',
        'mois',
    ];

    public function contratMaintenance(): BelongsTo
    {
        return $this->belongsTo(ContratMaintenance::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'depassement_valide' => 'boolean',
            'est_plafonne' => 'boolean',
            'mois' => 'date',
        ];
    }
}
