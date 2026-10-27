<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ElementTelecomFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Élément télécom d'un client — ligne, autocommutateur, abonnement…
 * (table legacy déjà nommée `elements_telecom`).
 *
 * La plus simple des trois entités du matériel spécifique client : aucun champ
 * chiffré côté legacy, pas d'adresse IP.
 *
 * La dépréciation d'un élément télécom passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`.
 *
 * @property int $id
 * @property int $client_id
 * @property string|null $libelle
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Collection<int, DemandeIntervention> $demandesInterventions
 * @property-read int|null $demandes_interventions_count
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|ElementTelecom actifs()
 * @method static Builder<static>|ElementTelecom actifsOuCourant(array|int|null $idCourant)
 * @method static ElementTelecomFactory factory($count = null, $state = [])
 * @method static Builder<static>|ElementTelecom newModelQuery()
 * @method static Builder<static>|ElementTelecom newQuery()
 * @method static Builder<static>|ElementTelecom onlyTrashed()
 * @method static Builder<static>|ElementTelecom query()
 * @method static Builder<static>|ElementTelecom whereClientId($value)
 * @method static Builder<static>|ElementTelecom whereCreatedAt($value)
 * @method static Builder<static>|ElementTelecom whereCreatedBy($value)
 * @method static Builder<static>|ElementTelecom whereDeletedAt($value)
 * @method static Builder<static>|ElementTelecom whereId($value)
 * @method static Builder<static>|ElementTelecom whereLibelle($value)
 * @method static Builder<static>|ElementTelecom whereUpdatedAt($value)
 * @method static Builder<static>|ElementTelecom whereUpdatedBy($value)
 * @method static Builder<static>|ElementTelecom withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ElementTelecom withoutTrashed()
 * @method static Builder<static>|ElementTelecom withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperElementTelecom
 */
class ElementTelecom extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<ElementTelecomFactory> */
    use HasFactory;

    protected $table = 'elements_telecom';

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
     * Demandes d'intervention portant sur cet élément télécom — remplace la FK
     * legacy `t95_demande_intervention.id_element_telecom_fk`, devenue la
     * relation polymorphique `elementable` en Phase 7.
     */
    public function demandesInterventions(): MorphMany
    {
        return $this->morphMany(DemandeIntervention::class, 'elementable');
    }
}
