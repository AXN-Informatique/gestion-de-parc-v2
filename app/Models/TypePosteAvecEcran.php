<?php

declare(strict_types=1);

namespace App\Models;

use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\TypePosteAvecEcranFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Liste blanche des types de postes exigeant au moins un écran rattaché pour que
 * la fiche d'un poste soit considérée complète (legacy `type_poste_avec_ecran`,
 * CHANGELOG_db.md:506-515, ticket #9334).
 *
 * La table ne porte pas d'indicateur d'activité : elle n'étend donc pas
 * ModeleReferentiel. Le legacy ne fournissait aucune interface de gestion (la
 * table n'était alimentée qu'en SQL manuel, R-TPE-2) ; décision D26 : un écran
 * d'administration est fourni en 2.0.
 *
 * @property int $id
 * @property int $type_poste_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read User|null $createdBy
 * @property-read TypePoste|null $typePoste
 * @property-read User|null $updatedBy
 *
 * @method static TypePosteAvecEcranFactory factory($count = null, $state = [])
 * @method static Builder<static>|TypePosteAvecEcran newModelQuery()
 * @method static Builder<static>|TypePosteAvecEcran newQuery()
 * @method static Builder<static>|TypePosteAvecEcran query()
 * @method static Builder<static>|TypePosteAvecEcran whereCreatedAt($value)
 * @method static Builder<static>|TypePosteAvecEcran whereCreatedBy($value)
 * @method static Builder<static>|TypePosteAvecEcran whereId($value)
 * @method static Builder<static>|TypePosteAvecEcran whereTypePosteId($value)
 * @method static Builder<static>|TypePosteAvecEcran whereUpdatedAt($value)
 * @method static Builder<static>|TypePosteAvecEcran whereUpdatedBy($value)
 *
 * @mixin Model
 * @mixin IdeHelperTypePosteAvecEcran
 */
class TypePosteAvecEcran extends Model
{
    /** @use HasFactory<TypePosteAvecEcranFactory> */
    use AuthorableTrait;

    use HasFactory;

    protected $table = 'types_postes_avec_ecran';

    protected $fillable = [
        'type_poste_id',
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

    /**
     * Type de poste concerné — item de la famille `type_poste`
     * (legacy `type_poste_avec_ecran.id_type_poste_fk`).
     */
    public function typePoste(): BelongsTo
    {
        return $this->belongsTo(TypePoste::class, 'type_poste_id');
    }
}
