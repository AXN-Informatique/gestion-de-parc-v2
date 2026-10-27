<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ImprimanteFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Imprimante installée chez un client (legacy `t10_imprimante`).
 *
 * Instance physique, à ne pas confondre avec le modèle du référentiel
 * (App\Models\ModeleImprimante, legacy `t11_imprimante_modele`) qui porte la
 * marque et la technologie d'impression.
 *
 * Chiffrement réversible (cast `encrypted`, jamais bcrypt, jamais d'appel manuel
 * à Crypt::encryptString()) sur `commentaires`, seul champ que le legacy
 * chiffrait réellement (`clt_imprimante.php` : `encrypt()`/`decrypt()`) — le
 * support AXN doit pouvoir le relire.
 *
 * La dépréciation d'une imprimante passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`. Une imprimante archivée reste rattachée aux
 * postes qui la référencent (RT-4d), elle n'est plus proposée à l'ajout.
 *
 * @property int $id
 * @property int $client_id
 * @property int|null $site_id
 * @property int|null $modele_imprimante_id
 * @property string|null $nom
 * @property string|null $chemin_reseau
 * @property string|null $numero_serie
 * @property string|null $commentaires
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
 * @property-read ModeleImprimante|null $modeleImprimante
 * @property-read Collection<int, Poste> $postes
 * @property-read int|null $postes_count
 * @property-read Site|null $site
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Imprimante actifs()
 * @method static Builder<static>|Imprimante actifsOuCourant(array|int|null $idCourant)
 * @method static ImprimanteFactory factory($count = null, $state = [])
 * @method static Builder<static>|Imprimante newModelQuery()
 * @method static Builder<static>|Imprimante newQuery()
 * @method static Builder<static>|Imprimante onlyTrashed()
 * @method static Builder<static>|Imprimante query()
 * @method static Builder<static>|Imprimante whereCheminReseau($value)
 * @method static Builder<static>|Imprimante whereClientId($value)
 * @method static Builder<static>|Imprimante whereCommentaires($value)
 * @method static Builder<static>|Imprimante whereCreatedAt($value)
 * @method static Builder<static>|Imprimante whereCreatedBy($value)
 * @method static Builder<static>|Imprimante whereDeletedAt($value)
 * @method static Builder<static>|Imprimante whereId($value)
 * @method static Builder<static>|Imprimante whereModeleImprimanteId($value)
 * @method static Builder<static>|Imprimante whereNom($value)
 * @method static Builder<static>|Imprimante whereNumeroSerie($value)
 * @method static Builder<static>|Imprimante whereSiteId($value)
 * @method static Builder<static>|Imprimante whereUpdatedAt($value)
 * @method static Builder<static>|Imprimante whereUpdatedBy($value)
 * @method static Builder<static>|Imprimante withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Imprimante withoutTrashed()
 * @method static Builder<static>|Imprimante withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperImprimante
 */
class Imprimante extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<ImprimanteFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'site_id',
        'modele_imprimante_id',
        'nom',
        'chemin_reseau',
        'numero_serie',
        'commentaires',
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
     * Demandes d'intervention portant sur cette imprimante — remplace la FK
     * legacy `t95_demande_intervention.id_imprimante_fk`, devenue la relation
     * polymorphique `elementable` en Phase 7.
     */
    public function demandesInterventions(): MorphMany
    {
        return $this->morphMany(DemandeIntervention::class, 'elementable');
    }

    /**
     * Site (établissement) où l'imprimante est installée (legacy `id_site_fk`).
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Modèle du référentiel (legacy `id_imprimante_modele_fk`).
     */
    public function modeleImprimante(): BelongsTo
    {
        return $this->belongsTo(ModeleImprimante::class);
    }

    /**
     * Postes sur lesquels cette imprimante est installée/accessible, avec
     * l'indicateur « locale » propre à cette association
     * (legacy `t03_10_poste_imprimante`).
     */
    public function postes(): BelongsToMany
    {
        return $this->belongsToMany(Poste::class, 'postes_imprimantes')
            ->withPivot(['est_locale', 'actif']);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'commentaires' => 'encrypted',
        ];
    }
}
