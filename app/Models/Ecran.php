<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EcranFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Modèles d'écrans du référentiel (legacy `t09_ecran`).
 *
 * `taille` est une saisie libre (legacy `varchar(20)`), sans unité imposée : elle
 * n'est volontairement pas typée en numérique.
 *
 * Dépréciation par archivage (soft delete) et non plus par un indicateur
 * `actif` : un écran archivé reste rattaché aux postes qui le référencent et
 * coché sur leur fiche (RT-4d), seule sa proposition à l'ajout disparaît.
 *
 * @property int $id
 * @property int $marque_id
 * @property string|null $modele
 * @property string|null $taille
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read User|null $createdBy
 * @property-read Marque|null $marque
 * @property-read Collection<int, Poste> $postes
 * @property-read int|null $postes_count
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Ecran actifs()
 * @method static Builder<static>|Ecran actifsOuCourant(array|int|null $idCourant)
 * @method static EcranFactory factory($count = null, $state = [])
 * @method static Builder<static>|Ecran newModelQuery()
 * @method static Builder<static>|Ecran newQuery()
 * @method static Builder<static>|Ecran onlyTrashed()
 * @method static Builder<static>|Ecran query()
 * @method static Builder<static>|Ecran whereCreatedAt($value)
 * @method static Builder<static>|Ecran whereCreatedBy($value)
 * @method static Builder<static>|Ecran whereDeletedAt($value)
 * @method static Builder<static>|Ecran whereId($value)
 * @method static Builder<static>|Ecran whereMarqueId($value)
 * @method static Builder<static>|Ecran whereModele($value)
 * @method static Builder<static>|Ecran whereTaille($value)
 * @method static Builder<static>|Ecran whereUpdatedAt($value)
 * @method static Builder<static>|Ecran whereUpdatedBy($value)
 * @method static Builder<static>|Ecran withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Ecran withoutTrashed()
 * @method static Builder<static>|Ecran withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperEcran
 */
class Ecran extends ModeleReferentiel
{
    /** @use HasFactory<EcranFactory> */
    use HasFactory;

    protected $fillable = [
        'marque_id',
        'modele',
        'taille',
    ];

    /**
     * Marque de l'écran — item de la famille `marque`
     * (legacy `t09_ecran.id_marque_ecran_fk`).
     */
    public function marque(): BelongsTo
    {
        return $this->belongsTo(Marque::class, 'marque_id');
    }

    /**
     * Postes sur lesquels cet écran est installé (legacy `t03_09_poste_ecran`).
     */
    public function postes(): BelongsToMany
    {
        return $this->belongsToMany(Poste::class, 'postes_ecrans');
    }

    public function libelleComplet(): string
    {
        return trim($this->marque?->libelle.' - '.$this->modele, ' -');
    }
}
