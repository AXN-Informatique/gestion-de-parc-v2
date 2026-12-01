<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ModelePosteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Modèles de postes du référentiel (legacy `t14_poste_modele`).
 *
 * Seule table du référentiel legacy dotée de colonnes FK NOT NULL et d'un index
 * unique `(marque, type de poste, modèle)` (CHANGELOG_db.md:496-497).
 *
 * @property int $id
 * @property int $marque_id
 * @property int $type_poste_id
 * @property string $modele
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read User|null $createdBy
 * @property-read Marque|null $marque
 * @property-read TypePoste|null $typePoste
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|ModelePoste actifs()
 * @method static Builder<static>|ModelePoste actifsOuCourant(array|int|null $idCourant)
 * @method static ModelePosteFactory factory($count = null, $state = [])
 * @method static Builder<static>|ModelePoste newModelQuery()
 * @method static Builder<static>|ModelePoste newQuery()
 * @method static Builder<static>|ModelePoste onlyTrashed()
 * @method static Builder<static>|ModelePoste query()
 * @method static Builder<static>|ModelePoste whereCreatedAt($value)
 * @method static Builder<static>|ModelePoste whereCreatedBy($value)
 * @method static Builder<static>|ModelePoste whereDeletedAt($value)
 * @method static Builder<static>|ModelePoste whereId($value)
 * @method static Builder<static>|ModelePoste whereMarqueId($value)
 * @method static Builder<static>|ModelePoste whereModele($value)
 * @method static Builder<static>|ModelePoste whereTypePosteId($value)
 * @method static Builder<static>|ModelePoste whereUpdatedAt($value)
 * @method static Builder<static>|ModelePoste whereUpdatedBy($value)
 * @method static Builder<static>|ModelePoste withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ModelePoste withoutTrashed()
 * @method static Builder<static>|ModelePoste withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperModelePoste
 */
class ModelePoste extends ModeleReferentiel
{
    /** @use HasFactory<ModelePosteFactory> */
    use HasFactory;

    protected $table = 'modeles_postes';

    protected $fillable = [
        'marque_id',
        'type_poste_id',
        'modele',
    ];

    /**
     * Marque du poste — item de la famille `marque`
     * (legacy `t14_poste_modele.id_marque_fk`).
     */
    public function marque(): BelongsTo
    {
        return $this->belongsTo(Marque::class, 'marque_id');
    }

    /**
     * Type de poste — item de la famille `type_poste`
     * (legacy `t14_poste_modele.id_type_poste_fk`).
     */
    public function typePoste(): BelongsTo
    {
        return $this->belongsTo(TypePoste::class, 'type_poste_id');
    }

    /**
     * Le legacy utilisait trois formats différents pour le même objet (R14-7) :
     * « {marque} - {modèle} - ({type}) » (modif_poste_pop.php:67),
     * « {type} - {marque} {modèle} » (clt_poste_frm.php:346) et « {modèle} » seul.
     *
     * Décision D22 : le premier est retenu comme format canonique, car c'est le
     * seul qui restitue les trois composantes du triplet unique.
     */
    public function libelleComplet(): string
    {
        return \sprintf(
            '%s - %s - (%s)',
            $this->marque?->libelle ?? '',
            $this->modele,
            $this->typePoste?->libelle ?? '',
        );
    }

    /**
     * Indique si les postes rattachés à ce modèle exigent au moins un écran pour
     * que leur fiche soit considérée comme complète (R-TPE-1,
     * clt_poste_init_fiche_complete.php:15-21 et :52).
     */
    public function exigeUnEcran(): bool
    {
        return TypePosteAvecEcran::query()
            ->where('type_poste_id', $this->type_poste_id)
            ->exists();
    }
}
