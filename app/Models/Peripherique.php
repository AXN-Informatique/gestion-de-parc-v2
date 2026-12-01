<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PeripheriqueFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Modèles de périphériques du référentiel (legacy `t13_peripherique`).
 *
 * `caracteristiques` est un texte libre qui sert de désignation dans le legacy
 * (titre de la popup de remplacement, modif_peripherique_pop.php:19).
 *
 * Dépréciation par archivage (soft delete) et non plus par un indicateur
 * `actif` : un périphérique archivé reste rattaché aux postes qui le référencent
 * et coché sur leur fiche (RT-4d), seule sa proposition à l'ajout disparaît.
 *
 * @property int $id
 * @property int|null $type_id
 * @property int $marque_id
 * @property string|null $caracteristiques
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
 * @property-read TypePeripherique|null $type
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Peripherique actifs()
 * @method static Builder<static>|Peripherique actifsOuCourant(array|int|null $idCourant)
 * @method static PeripheriqueFactory factory($count = null, $state = [])
 * @method static Builder<static>|Peripherique newModelQuery()
 * @method static Builder<static>|Peripherique newQuery()
 * @method static Builder<static>|Peripherique onlyTrashed()
 * @method static Builder<static>|Peripherique query()
 * @method static Builder<static>|Peripherique whereCaracteristiques($value)
 * @method static Builder<static>|Peripherique whereCreatedAt($value)
 * @method static Builder<static>|Peripherique whereCreatedBy($value)
 * @method static Builder<static>|Peripherique whereDeletedAt($value)
 * @method static Builder<static>|Peripherique whereId($value)
 * @method static Builder<static>|Peripherique whereMarqueId($value)
 * @method static Builder<static>|Peripherique whereTypeId($value)
 * @method static Builder<static>|Peripherique whereUpdatedAt($value)
 * @method static Builder<static>|Peripherique whereUpdatedBy($value)
 * @method static Builder<static>|Peripherique withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Peripherique withoutTrashed()
 * @method static Builder<static>|Peripherique withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperPeripherique
 */
class Peripherique extends ModeleReferentiel
{
    /** @use HasFactory<PeripheriqueFactory> */
    use HasFactory;

    protected $fillable = [
        'type_id',
        'marque_id',
        'caracteristiques',
    ];

    /**
     * Type de périphérique — item de la famille `type_peripherique`
     * (legacy `t13_peripherique.id_type_peripherique_fk`).
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TypePeripherique::class, 'type_id');
    }

    /**
     * Marque du périphérique — item de la famille `marque`
     * (legacy `t13_peripherique.id_marque_peripherique_fk`).
     */
    public function marque(): BelongsTo
    {
        return $this->belongsTo(Marque::class, 'marque_id');
    }

    /**
     * Postes sur lesquels ce périphérique est installé
     * (legacy `t03_13_poste_peripherique`).
     */
    public function postes(): BelongsToMany
    {
        return $this->belongsToMany(Poste::class, 'postes_peripheriques');
    }

    /**
     * Le legacy n'affichait que le type dans le sélecteur de remplacement, ce qui
     * rendait les options indistinguables (RT-5) : la marque est ajoutée ici.
     */
    public function libelleComplet(): string
    {
        return trim(($this->type?->libelle ?? '').' - '.($this->marque?->libelle ?? ''), ' -');
    }
}
