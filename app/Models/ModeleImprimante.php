<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ModeleImprimanteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Modèles d'imprimantes du référentiel (legacy `t11_imprimante_modele`).
 *
 * Dépréciation par archivage (soft delete) et non plus par un indicateur
 * `actif` : un modèle archivé reste affiché sur les imprimantes qui le
 * référencent et proposé dans leur liste déroulante (RT-4d), seule sa
 * proposition sur les autres fiches disparaît.
 *
 * @property int $id
 * @property int $marque_id
 * @property string|null $modele
 * @property int|null $technologie_id
 * @property bool $couleur
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read User|null $createdBy
 * @property-read Marque|null $marque
 * @property-read TechnologieImprimante|null $technologie
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|ModeleImprimante actifs()
 * @method static Builder<static>|ModeleImprimante actifsOuCourant(array|int|null $idCourant)
 * @method static ModeleImprimanteFactory factory($count = null, $state = [])
 * @method static Builder<static>|ModeleImprimante newModelQuery()
 * @method static Builder<static>|ModeleImprimante newQuery()
 * @method static Builder<static>|ModeleImprimante onlyTrashed()
 * @method static Builder<static>|ModeleImprimante query()
 * @method static Builder<static>|ModeleImprimante whereCouleur($value)
 * @method static Builder<static>|ModeleImprimante whereCreatedAt($value)
 * @method static Builder<static>|ModeleImprimante whereCreatedBy($value)
 * @method static Builder<static>|ModeleImprimante whereDeletedAt($value)
 * @method static Builder<static>|ModeleImprimante whereId($value)
 * @method static Builder<static>|ModeleImprimante whereMarqueId($value)
 * @method static Builder<static>|ModeleImprimante whereModele($value)
 * @method static Builder<static>|ModeleImprimante whereTechnologieId($value)
 * @method static Builder<static>|ModeleImprimante whereUpdatedAt($value)
 * @method static Builder<static>|ModeleImprimante whereUpdatedBy($value)
 * @method static Builder<static>|ModeleImprimante withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ModeleImprimante withoutTrashed()
 * @method static Builder<static>|ModeleImprimante withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperModeleImprimante
 */
class ModeleImprimante extends ModeleReferentiel
{
    /** @use HasFactory<ModeleImprimanteFactory> */
    use HasFactory;

    protected $table = 'modeles_imprimantes';

    protected $fillable = [
        'marque_id',
        'modele',
        'technologie_id',
        'couleur',
    ];

    /**
     * Marque de l'imprimante — item de la famille `marque`
     * (legacy `t11_imprimante_modele.id_marque_imprimante_fk`).
     */
    public function marque(): BelongsTo
    {
        return $this->belongsTo(Marque::class, 'marque_id');
    }

    /**
     * Technologie d'impression — item de la famille `technologie_imprimante`
     * (legacy `t11_imprimante_modele.id_technologie_imprimante_fk`).
     */
    public function technologie(): BelongsTo
    {
        return $this->belongsTo(TechnologieImprimante::class, 'technologie_id');
    }

    /**
     * Représentation textuelle du legacy : « {marque} - {modèle} », la technologie
     * n'y figure pas (R11-7, modif_imprimante_pop.php:59).
     */
    public function libelleComplet(): string
    {
        return trim($this->marque?->libelle.' - '.$this->modele, ' -');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'couleur' => 'boolean',
        ];
    }
}
