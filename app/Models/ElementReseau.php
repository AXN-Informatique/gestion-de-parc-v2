<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ElementReseauFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Élément réseau d'un client — switch, routeur, borne… (legacy
 * `t15_element_reseau`).
 *
 * Chiffrement réversible (cast `encrypted`) sur `caracteristiques`, seul champ
 * que le legacy chiffrait réellement (`clt_element_reseau.php` :
 * `encrypt()`/`decrypt()`) — le support AXN doit pouvoir le relire.
 *
 * L'adresse IP, reconstituée côté legacy à partir de quatre octets saisis
 * séparément, est ici un simple champ texte au format IPv4.
 *
 * La dépréciation d'un élément réseau passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`.
 *
 * @property int $id
 * @property int $client_id
 * @property string|null $libelle
 * @property string|null $caracteristiques
 * @property string|null $adresse_ip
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
 * @method static Builder<static>|ElementReseau actifs()
 * @method static Builder<static>|ElementReseau actifsOuCourant(array|int|null $idCourant)
 * @method static ElementReseauFactory factory($count = null, $state = [])
 * @method static Builder<static>|ElementReseau newModelQuery()
 * @method static Builder<static>|ElementReseau newQuery()
 * @method static Builder<static>|ElementReseau onlyTrashed()
 * @method static Builder<static>|ElementReseau query()
 * @method static Builder<static>|ElementReseau whereAdresseIp($value)
 * @method static Builder<static>|ElementReseau whereCaracteristiques($value)
 * @method static Builder<static>|ElementReseau whereClientId($value)
 * @method static Builder<static>|ElementReseau whereCreatedAt($value)
 * @method static Builder<static>|ElementReseau whereCreatedBy($value)
 * @method static Builder<static>|ElementReseau whereDeletedAt($value)
 * @method static Builder<static>|ElementReseau whereId($value)
 * @method static Builder<static>|ElementReseau whereLibelle($value)
 * @method static Builder<static>|ElementReseau whereUpdatedAt($value)
 * @method static Builder<static>|ElementReseau whereUpdatedBy($value)
 * @method static Builder<static>|ElementReseau withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ElementReseau withoutTrashed()
 * @method static Builder<static>|ElementReseau withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperElementReseau
 */
class ElementReseau extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<ElementReseauFactory> */
    use HasFactory;

    protected $table = 'elements_reseau';

    protected $fillable = [
        'client_id',
        'libelle',
        'caracteristiques',
        'adresse_ip',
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
     * Demandes d'intervention portant sur cet élément réseau — remplace la FK
     * legacy `t95_demande_intervention.id_element_reseau_fk`, devenue la
     * relation polymorphique `elementable` en Phase 7.
     */
    public function demandesInterventions(): MorphMany
    {
        return $this->morphMany(DemandeIntervention::class, 'elementable');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'caracteristiques' => 'encrypted',
        ];
    }
}
