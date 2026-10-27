<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ServiceFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Service interne (organigramme) d'un client (legacy `t12_service`).
 *
 * La dépréciation d'un service passe par l'archivage (soft delete) et non plus
 * par un indicateur `actif`.
 *
 * @property int $id
 * @property int $client_id
 * @property string|null $nom
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read User|null $updatedBy
 * @property-read Collection<int, Utilisateur> $utilisateurs
 * @property-read int|null $utilisateurs_count
 *
 * @method static Builder<static>|Service actifs()
 * @method static Builder<static>|Service actifsOuCourant(array|int|null $idCourant)
 * @method static ServiceFactory factory($count = null, $state = [])
 * @method static Builder<static>|Service newModelQuery()
 * @method static Builder<static>|Service newQuery()
 * @method static Builder<static>|Service onlyTrashed()
 * @method static Builder<static>|Service query()
 * @method static Builder<static>|Service whereClientId($value)
 * @method static Builder<static>|Service whereCreatedAt($value)
 * @method static Builder<static>|Service whereCreatedBy($value)
 * @method static Builder<static>|Service whereDeletedAt($value)
 * @method static Builder<static>|Service whereId($value)
 * @method static Builder<static>|Service whereNom($value)
 * @method static Builder<static>|Service whereUpdatedAt($value)
 * @method static Builder<static>|Service whereUpdatedBy($value)
 * @method static Builder<static>|Service withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Service withoutTrashed()
 * @method static Builder<static>|Service withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperService
 */
class Service extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'nom',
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

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Utilisateurs de l'annuaire rattachés à ce service.
     */
    public function utilisateurs(): HasMany
    {
        return $this->hasMany(Utilisateur::class);
    }
}
