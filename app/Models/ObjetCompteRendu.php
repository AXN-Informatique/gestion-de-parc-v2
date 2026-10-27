<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ObjetCompteRenduFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Objet de compte-rendu d'un client (legacy `t19_objets_compte_rendu`).
 *
 * Référentiel *client* et non référentiel global : chaque client définit sa
 * propre nomenclature, proposée ensuite dans le formulaire de compte-rendu
 * d'intervention (legacy `clt_tache.php`, liste filtrée sur
 * `id_client_fk = $_SESSION['Log_id_client']` et `t19_actif = 1`).
 *
 * Même patron que Service : rattachement au client, aucune suppression — le
 * legacy (`clt_objets_compte_rendu.php`) ne propose que la création, la
 * modification et la (dés)activation. La dépréciation passe désormais par
 * l'archivage (soft delete) et non plus par un indicateur `actif` : un objet
 * archivé reste affiché par les comptes-rendus d'intervention qui le désignent
 * (RT-4d), il cesse seulement d'être proposé à la saisie.
 *
 * @property int $id
 * @property int $client_id
 * @property string $libelle
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Collection<int, Intervention> $interventions
 * @property-read int|null $interventions_count
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|ObjetCompteRendu actifs()
 * @method static Builder<static>|ObjetCompteRendu actifsOuCourant(array|int|null $idCourant)
 * @method static ObjetCompteRenduFactory factory($count = null, $state = [])
 * @method static Builder<static>|ObjetCompteRendu newModelQuery()
 * @method static Builder<static>|ObjetCompteRendu newQuery()
 * @method static Builder<static>|ObjetCompteRendu onlyTrashed()
 * @method static Builder<static>|ObjetCompteRendu query()
 * @method static Builder<static>|ObjetCompteRendu whereClientId($value)
 * @method static Builder<static>|ObjetCompteRendu whereCreatedAt($value)
 * @method static Builder<static>|ObjetCompteRendu whereCreatedBy($value)
 * @method static Builder<static>|ObjetCompteRendu whereDeletedAt($value)
 * @method static Builder<static>|ObjetCompteRendu whereId($value)
 * @method static Builder<static>|ObjetCompteRendu whereLibelle($value)
 * @method static Builder<static>|ObjetCompteRendu whereUpdatedAt($value)
 * @method static Builder<static>|ObjetCompteRendu whereUpdatedBy($value)
 * @method static Builder<static>|ObjetCompteRendu withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ObjetCompteRendu withoutTrashed()
 * @method static Builder<static>|ObjetCompteRendu withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperObjetCompteRendu
 */
class ObjetCompteRendu extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<ObjetCompteRenduFactory> */
    use HasFactory;

    protected $table = 'objets_compte_rendu';

    protected $fillable = [
        'client_id',
        'libelle',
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
     * Comptes-rendus d'intervention classés sous cet objet.
     */
    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }
}
