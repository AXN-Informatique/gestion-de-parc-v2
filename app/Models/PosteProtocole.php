<?php

declare(strict_types=1);

namespace App\Models;

use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\PosteProtocoleFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Configuration réseau d'un poste (legacy `t03_06_poste_protocole`).
 *
 * Ce n'est pas un pivot pur : la ligne porte ses propres données (adresse IP,
 * DHCP, nom d'ordinateur, domaine) et un poste peut en avoir plusieurs, une par
 * protocole. La clé composite du legacy est remplacée par une clé
 * auto-incrémentée, l'unicité `(poste, protocole)` restant garantie par un index.
 *
 * @property int $id
 * @property int $poste_id
 * @property int $protocole_id
 * @property string|null $adresse_ip
 * @property bool $dhcp
 * @property string|null $nom_ordinateur
 * @property string|null $domaine
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read User|null $createdBy
 * @property-read Poste|null $poste
 * @property-read Protocole|null $protocole
 * @property-read User|null $updatedBy
 *
 * @method static PosteProtocoleFactory factory($count = null, $state = [])
 * @method static Builder<static>|PosteProtocole newModelQuery()
 * @method static Builder<static>|PosteProtocole newQuery()
 * @method static Builder<static>|PosteProtocole query()
 * @method static Builder<static>|PosteProtocole whereAdresseIp($value)
 * @method static Builder<static>|PosteProtocole whereCreatedAt($value)
 * @method static Builder<static>|PosteProtocole whereCreatedBy($value)
 * @method static Builder<static>|PosteProtocole whereDhcp($value)
 * @method static Builder<static>|PosteProtocole whereDomaine($value)
 * @method static Builder<static>|PosteProtocole whereId($value)
 * @method static Builder<static>|PosteProtocole whereNomOrdinateur($value)
 * @method static Builder<static>|PosteProtocole wherePosteId($value)
 * @method static Builder<static>|PosteProtocole whereProtocoleId($value)
 * @method static Builder<static>|PosteProtocole whereUpdatedAt($value)
 * @method static Builder<static>|PosteProtocole whereUpdatedBy($value)
 *
 * @mixin Model
 * @mixin IdeHelperPosteProtocole
 */
class PosteProtocole extends Model
{
    /** @use HasFactory<PosteProtocoleFactory> */
    use AuthorableTrait;

    use HasFactory;

    protected $table = 'postes_protocoles';

    protected $fillable = [
        'poste_id',
        'protocole_id',
        'adresse_ip',
        'dhcp',
        'nom_ordinateur',
        'domaine',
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

    public function poste(): BelongsTo
    {
        return $this->belongsTo(Poste::class);
    }

    /**
     * Protocole réseau — item de la famille `protocole`
     * (legacy `id_protocole_fk`).
     */
    public function protocole(): BelongsTo
    {
        return $this->belongsTo(Protocole::class, 'protocole_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dhcp' => 'boolean',
        ];
    }
}
