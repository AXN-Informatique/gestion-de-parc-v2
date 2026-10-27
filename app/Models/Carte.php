<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CarteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Cartes réseau du référentiel (legacy `t05_carte`).
 *
 * `debit` est une saisie libre (legacy `varchar(20)`), sans unité imposée :
 * 38 lignes vides en base.
 *
 * Dépréciation par archivage (soft delete) et non plus par un indicateur
 * `actif` : une carte archivée reste rattachée aux postes qui la référencent et
 * cochée sur leur fiche (RT-4d), seule sa proposition à l'ajout disparaît.
 *
 * @property int $id
 * @property string $nom
 * @property string|null $debit
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read User|null $createdBy
 * @property-read Collection<int, Poste> $postes
 * @property-read int|null $postes_count
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Carte actifs()
 * @method static Builder<static>|Carte actifsOuCourant(array|int|null $idCourant)
 * @method static CarteFactory factory($count = null, $state = [])
 * @method static Builder<static>|Carte newModelQuery()
 * @method static Builder<static>|Carte newQuery()
 * @method static Builder<static>|Carte onlyTrashed()
 * @method static Builder<static>|Carte query()
 * @method static Builder<static>|Carte whereCreatedAt($value)
 * @method static Builder<static>|Carte whereCreatedBy($value)
 * @method static Builder<static>|Carte whereDebit($value)
 * @method static Builder<static>|Carte whereDeletedAt($value)
 * @method static Builder<static>|Carte whereId($value)
 * @method static Builder<static>|Carte whereNom($value)
 * @method static Builder<static>|Carte whereUpdatedAt($value)
 * @method static Builder<static>|Carte whereUpdatedBy($value)
 * @method static Builder<static>|Carte withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Carte withoutTrashed()
 * @method static Builder<static>|Carte withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperCarte
 */
class Carte extends ModeleReferentiel
{
    /** @use HasFactory<CarteFactory> */
    use HasFactory;

    protected $fillable = [
        'nom',
        'debit',
    ];

    /**
     * Postes sur lesquels cette carte est installée
     * (legacy `t03_05_poste_carte`).
     */
    public function postes(): BelongsToMany
    {
        return $this->belongsToMany(Poste::class, 'postes_cartes');
    }

    public function libelleComplet(): string
    {
        return $this->nom;
    }
}
