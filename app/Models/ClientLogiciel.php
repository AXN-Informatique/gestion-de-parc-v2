<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\ClientLogicielFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Licence logicielle détenue par un client (legacy `t01_08_client_logiciel`).
 *
 * À ne pas confondre avec le modèle Logiciel, qui est le catalogue global
 * (référentiel partagé) : ici il s'agit de l'exemplaire acquis par un client
 * précis, avec son n° de série, son type de licence et le nombre de postes
 * qu'elle autorise.
 *
 * Dépréciation par archivage (soft delete) et non par un indicateur `actif` :
 * une licence archivée disparaît des listes de saisie, mais reste installée sur
 * les postes qui la portent et reste affichée par les comptes-rendus
 * d'intervention qui la désignent (RT-4d).
 *
 * Chiffrement réversible (cast `encrypted`, jamais bcrypt, jamais d'appel manuel
 * à Crypt::encryptString()) sur le seul champ que le legacy chiffrait
 * (`clt_logiciel.php` : `encrypt()`/`decrypt()` sur `commentaires`). Ce champ
 * « Commentaires AXN » n'était rendu que pour un profil `ADM` côté legacy : le
 * support AXN doit pouvoir le relire.
 *
 * @property int $id
 * @property int $client_id
 * @property int $logiciel_id
 * @property string|null $numero_serie
 * @property Carbon|null $date_achat
 * @property int|null $type_licence_id
 * @property int|null $nombre_licences
 * @property string|null $commentaires
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Logiciel|null $logiciel
 * @property-read Collection<int, Poste> $postes
 * @property-read int|null $postes_count
 * @property-read TypeLicence|null $typeLicence
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|ClientLogiciel actifs()
 * @method static Builder<static>|ClientLogiciel actifsOuCourant(array|int|null $idCourant)
 * @method static Builder<static>|ClientLogiciel enDepassement()
 * @method static ClientLogicielFactory factory($count = null, $state = [])
 * @method static Builder<static>|ClientLogiciel jamaisInstallees()
 * @method static Builder<static>|ClientLogiciel newModelQuery()
 * @method static Builder<static>|ClientLogiciel newQuery()
 * @method static Builder<static>|ClientLogiciel onlyTrashed()
 * @method static Builder<static>|ClientLogiciel query()
 * @method static Builder<static>|ClientLogiciel whereClientId($value)
 * @method static Builder<static>|ClientLogiciel whereCommentaires($value)
 * @method static Builder<static>|ClientLogiciel whereCreatedAt($value)
 * @method static Builder<static>|ClientLogiciel whereCreatedBy($value)
 * @method static Builder<static>|ClientLogiciel whereDateAchat($value)
 * @method static Builder<static>|ClientLogiciel whereDeletedAt($value)
 * @method static Builder<static>|ClientLogiciel whereId($value)
 * @method static Builder<static>|ClientLogiciel whereLogicielId($value)
 * @method static Builder<static>|ClientLogiciel whereNombreLicences($value)
 * @method static Builder<static>|ClientLogiciel whereNumeroSerie($value)
 * @method static Builder<static>|ClientLogiciel whereTypeLicenceId($value)
 * @method static Builder<static>|ClientLogiciel whereUpdatedAt($value)
 * @method static Builder<static>|ClientLogiciel whereUpdatedBy($value)
 * @method static Builder<static>|ClientLogiciel withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|ClientLogiciel withoutTrashed()
 * @method static Builder<static>|ClientLogiciel withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperClientLogiciel
 */
class ClientLogiciel extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<ClientLogicielFactory> */
    use HasFactory;

    /**
     * Nom contractuel, déjà déclaré en Phase 1 comme table référençant le
     * référentiel (RemplacementReferentielService, TypeParametreSimple::references()) :
     * la convention Eloquent donnerait `client_logiciels`.
     */
    protected $table = 'clients_logiciels';

    protected $fillable = [
        'client_id',
        'logiciel_id',
        'numero_serie',
        'date_achat',
        'type_licence_id',
        'nombre_licences',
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
     * Logiciel du catalogue global auquel cette licence se rattache
     * (legacy `id_logiciel_fk`).
     */
    public function logiciel(): BelongsTo
    {
        return $this->belongsTo(Logiciel::class);
    }

    /**
     * Type de licence — item de la famille `type_licence`
     * (legacy `id_type_licence_fk`).
     */
    public function typeLicence(): BelongsTo
    {
        return $this->belongsTo(TypeLicence::class, 'type_licence_id');
    }

    /**
     * Postes du client sur lesquels cette licence est installée
     * (legacy `t03_08_poste_logiciel`).
     */
    public function postes(): BelongsToMany
    {
        return $this->belongsToMany(Poste::class, 'postes_clients_logiciels');
    }

    /**
     * Licences dont le nombre de postes équipés dépasse le nombre de licences
     * achetées : non-conformité, jamais détectée automatiquement côté legacy.
     * Partagé entre la synthèse de la fiche client et le tableau de bord.
     */
    public function scopeEnDepassement(Builder $query): void
    {
        $query->withCount('postes')
            ->whereNotNull('nombre_licences')
            ->havingRaw('postes_count > nombre_licences');
    }

    /**
     * Licences payées mais jamais installées sur un poste.
     */
    public function scopeJamaisInstallees(Builder $query): void
    {
        $query->withCount('postes')->having('postes_count', 0);
    }

    /**
     * Statut de conformité de cette licence. Réutilise `postes_count` s'il a
     * déjà été chargé par un `withCount('postes')` en amont (cas des listings) :
     * ne relance jamais de requête pour l'afficher dans une liste.
     */
    public function conformite(): string
    {
        $postesCount = (int) ($this->postes_count ?? $this->postes()->count());

        // L'absence d'installation prime sur l'absence de plafond déclaré :
        // une licence à 0 poste est « jamais installée » qu'on connaisse ou
        // non son nombre de licences achetées (cohérent avec scopeJamaisInstallees()).
        if ($postesCount === 0) {
            return 'jamais_installee';
        }

        if ($this->nombre_licences === null) {
            return 'indetermine';
        }

        if ($postesCount > $this->nombre_licences) {
            return 'depassement';
        }

        return 'conforme';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_achat' => 'date',
            'commentaires' => 'encrypted',
        ];
    }
}
