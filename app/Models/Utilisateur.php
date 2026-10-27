<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archivable;
use Axn\EloquentAuthorable\AuthorableTrait;
use Database\Factories\UtilisateurFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Utilisateur de poste d'un client — annuaire IT (legacy `t02_utilisateur`).
 *
 * Ce n'est PAS un compte d'authentification extranet : l'accès extranet reste
 * porté par les deux comptes partagés de l'entreprise (modèle Client).
 *
 * Chiffrement réversible (cast `encrypted`, jamais bcrypt, jamais d'appel manuel
 * à Crypt::encryptString()) uniquement sur les 6 champs que le legacy chiffrait
 * réellement (`clt_utilisateur.php` : `encrypt()`/`decrypt()` sur `pass_utilisateur`,
 * `commentaire_utilisateur`, `mot_de_passe`, `mail_aliases`, `mail_redirections`,
 * `commentaire_mail`). `login_utilisateur` et `nom_compte` (→ `identifiant_session`
 * et `identifiant_messagerie`) n'étaient JAMAIS chiffrés côté legacy — seulement
 * masqués à l'affichage (`****`) pour un profil non-ADM — et restent donc en
 * texte simple ici.
 *
 * La dépréciation d'un utilisateur passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`. Les rattachements poste ↔ utilisateur déjà
 * enregistrés sont conservés : un utilisateur archivé reste coché sur la fiche
 * des postes auxquels il est rattaché (RT-4d), il n'est simplement plus proposé
 * à l'ajout.
 *
 * @property int $id
 * @property int $client_id
 * @property int|null $service_id
 * @property string|null $nom
 * @property string|null $prenom
 * @property string|null $telephone
 * @property string|null $fax
 * @property string|null $email
 * @property string|null $identifiant_session
 * @property string|null $mot_de_passe_session
 * @property string|null $email_messagerie
 * @property string|null $identifiant_messagerie
 * @property string|null $mot_de_passe_messagerie
 * @property string|null $alias_messagerie
 * @property string|null $redirections_messagerie
 * @property string|null $notes
 * @property string|null $notes_messagerie
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Collection<int, Poste> $postes
 * @property-read int|null $postes_count
 * @property-read Service|null $service
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Utilisateur actifs()
 * @method static Builder<static>|Utilisateur actifsOuCourant(array|int|null $idCourant)
 * @method static UtilisateurFactory factory($count = null, $state = [])
 * @method static Builder<static>|Utilisateur newModelQuery()
 * @method static Builder<static>|Utilisateur newQuery()
 * @method static Builder<static>|Utilisateur onlyTrashed()
 * @method static Builder<static>|Utilisateur query()
 * @method static Builder<static>|Utilisateur whereAliasMessagerie($value)
 * @method static Builder<static>|Utilisateur whereClientId($value)
 * @method static Builder<static>|Utilisateur whereCreatedAt($value)
 * @method static Builder<static>|Utilisateur whereCreatedBy($value)
 * @method static Builder<static>|Utilisateur whereDeletedAt($value)
 * @method static Builder<static>|Utilisateur whereEmail($value)
 * @method static Builder<static>|Utilisateur whereEmailMessagerie($value)
 * @method static Builder<static>|Utilisateur whereFax($value)
 * @method static Builder<static>|Utilisateur whereId($value)
 * @method static Builder<static>|Utilisateur whereIdentifiantMessagerie($value)
 * @method static Builder<static>|Utilisateur whereIdentifiantSession($value)
 * @method static Builder<static>|Utilisateur whereMotDePasseMessagerie($value)
 * @method static Builder<static>|Utilisateur whereMotDePasseSession($value)
 * @method static Builder<static>|Utilisateur whereNom($value)
 * @method static Builder<static>|Utilisateur whereNotes($value)
 * @method static Builder<static>|Utilisateur whereNotesMessagerie($value)
 * @method static Builder<static>|Utilisateur wherePrenom($value)
 * @method static Builder<static>|Utilisateur whereRedirectionsMessagerie($value)
 * @method static Builder<static>|Utilisateur whereServiceId($value)
 * @method static Builder<static>|Utilisateur whereTelephone($value)
 * @method static Builder<static>|Utilisateur whereUpdatedAt($value)
 * @method static Builder<static>|Utilisateur whereUpdatedBy($value)
 * @method static Builder<static>|Utilisateur withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Utilisateur withoutTrashed()
 * @method static Builder<static>|Utilisateur withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperUtilisateur
 */
class Utilisateur extends Model
{
    use Archivable;
    use AuthorableTrait;

    /** @use HasFactory<UtilisateurFactory> */
    use HasFactory;

    protected $table = 'utilisateurs';

    protected $fillable = [
        'client_id',
        'service_id',
        'nom',
        'prenom',
        'telephone',
        'fax',
        'email',
        'identifiant_session',
        'mot_de_passe_session',
        'email_messagerie',
        'identifiant_messagerie',
        'mot_de_passe_messagerie',
        'alias_messagerie',
        'redirections_messagerie',
        'notes',
        'notes_messagerie',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Postes rattachés à cet utilisateur (legacy `t03_02_poste_utilisateur`).
     */
    public function postes(): BelongsToMany
    {
        return $this->belongsToMany(Poste::class, 'postes_utilisateurs');
    }

    /**
     * Libellé affichable de l'utilisateur.
     */
    public function nomComplet(): string
    {
        return trim(($this->nom ?? '').' '.($this->prenom ?? ''));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mot_de_passe_session' => 'encrypted',
            'mot_de_passe_messagerie' => 'encrypted',
            'alias_messagerie' => 'encrypted',
            'redirections_messagerie' => 'encrypted',
            'notes' => 'encrypted',
            'notes_messagerie' => 'encrypted',
        ];
    }
}
