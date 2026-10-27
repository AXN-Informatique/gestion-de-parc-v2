<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\SiteFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Site (établissement géographique) d'un client (legacy `t17_site`).
 *
 * À ne pas confondre avec `Client::$site_web` (site internet du client).
 *
 * La dépréciation d'un site passe par l'archivage (soft delete) et non plus par
 * un indicateur `actif`.
 *
 * @property int $id
 * @property int $client_id
 * @property string $nom
 * @property string|null $adresse
 * @property string|null $code_postal
 * @property string|null $ville
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Client|null $client
 * @property-read Collection<int, ContratMaintenance> $contratsMaintenance
 * @property-read int|null $contrats_maintenance_count
 * @property-read User|null $createdBy
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Site actifs()
 * @method static Builder<static>|Site actifsOuCourant(array|int|null $idCourant)
 * @method static SiteFactory factory($count = null, $state = [])
 * @method static Builder<static>|Site newModelQuery()
 * @method static Builder<static>|Site newQuery()
 * @method static Builder<static>|Site onlyTrashed()
 * @method static Builder<static>|Site query()
 * @method static Builder<static>|Site whereAdresse($value)
 * @method static Builder<static>|Site whereClientId($value)
 * @method static Builder<static>|Site whereCodePostal($value)
 * @method static Builder<static>|Site whereCreatedAt($value)
 * @method static Builder<static>|Site whereCreatedBy($value)
 * @method static Builder<static>|Site whereDeletedAt($value)
 * @method static Builder<static>|Site whereId($value)
 * @method static Builder<static>|Site whereNom($value)
 * @method static Builder<static>|Site whereUpdatedAt($value)
 * @method static Builder<static>|Site whereUpdatedBy($value)
 * @method static Builder<static>|Site whereVille($value)
 * @method static Builder<static>|Site withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Site withoutTrashed()
 * @method static Builder<static>|Site withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperSite
 */
class Site extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'nom',
        'adresse',
        'code_postal',
        'ville',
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
     * Contrats de maintenance couvrant ce site, avec la durée de déplacement
     * forfaitaire retenue pour chacun (legacy `t90_17_site_cm`).
     */
    public function contratsMaintenance(): BelongsToMany
    {
        return $this->belongsToMany(ContratMaintenance::class, 'contrat_maintenance_site')
            ->withPivot('duree_deplacement_minutes');
    }
}
