<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LogicielFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Catalogue des logiciels (legacy `t08_logiciel`).
 *
 * L'éditeur est facultatif : 264 lignes sans éditeur en base. C'est le seul cas
 * du domaine où la normalisation « NULL » du legacy est fonctionnelle.
 *
 * @property int $id
 * @property int|null $editeur_id
 * @property string $nom
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Collection<int, ClientLogiciel> $clientsLogiciels
 * @property-read int|null $clients_logiciels_count
 * @property-read User|null $createdBy
 * @property-read EditeurLogiciel|null $editeur
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Logiciel actifs()
 * @method static Builder<static>|Logiciel actifsOuCourant(array|int|null $idCourant)
 * @method static LogicielFactory factory($count = null, $state = [])
 * @method static Builder<static>|Logiciel newModelQuery()
 * @method static Builder<static>|Logiciel newQuery()
 * @method static Builder<static>|Logiciel onlyTrashed()
 * @method static Builder<static>|Logiciel query()
 * @method static Builder<static>|Logiciel whereCreatedAt($value)
 * @method static Builder<static>|Logiciel whereCreatedBy($value)
 * @method static Builder<static>|Logiciel whereDeletedAt($value)
 * @method static Builder<static>|Logiciel whereDescription($value)
 * @method static Builder<static>|Logiciel whereEditeurId($value)
 * @method static Builder<static>|Logiciel whereId($value)
 * @method static Builder<static>|Logiciel whereNom($value)
 * @method static Builder<static>|Logiciel whereUpdatedAt($value)
 * @method static Builder<static>|Logiciel whereUpdatedBy($value)
 * @method static Builder<static>|Logiciel withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Logiciel withoutTrashed()
 * @method static Builder<static>|Logiciel withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperLogiciel
 */
class Logiciel extends ModeleReferentiel
{
    /** @use HasFactory<LogicielFactory> */
    use HasFactory;

    protected $fillable = [
        'editeur_id',
        'nom',
        'description',
    ];

    /**
     * Éditeur du logiciel — item de la famille `editeur_logiciel`
     * (legacy `t08_logiciel.id_editeur_fk`).
     */
    public function editeur(): BelongsTo
    {
        return $this->belongsTo(EditeurLogiciel::class, 'editeur_id');
    }

    /**
     * Licences clientes rattachées à ce logiciel du catalogue
     * (legacy `t01_08_client_logiciel.id_logiciel_fk`).
     */
    public function clientsLogiciels(): HasMany
    {
        return $this->hasMany(ClientLogiciel::class);
    }

    public function libelleComplet(): string
    {
        return $this->nom;
    }
}
