<?php

declare(strict_types=1);

namespace App\Models;

use Axn\EloquentAuthorable\AuthorableTrait;
use Axn\MediaLibraryHelpers\Models\Media;
use Database\Factories\ProcedureFactory;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;

/**
 * Procédure documentaire d'un client (legacy `t16_procedure`).
 *
 * Chiffrement réversible (cast `encrypted`, jamais bcrypt, jamais d'appel manuel
 * à Crypt::encryptString()) sur `description`, le seul champ que le legacy
 * chiffrait (`procedure.php` : `encrypt()`/`decrypt()`). Le cast corrige par
 * construction le bug du legacy relevé dans l'analyse métier : la popup
 * `procedure_print_pop.php` lisait cette colonne sans la déchiffrer et imprimait
 * donc la chaîne chiffrée. Avec un cast, il n'existe plus qu'un seul point de
 * lecture/écriture, la valeur ne peut plus être lue chiffrée par erreur.
 *
 * Pas de notion d'actif/inactif, contrairement aux autres ressources clientes
 * (Phases 2 à 5) : le legacy n'en a jamais eu sur ce domaine. Pas de suppression
 * non plus — aucun des 4 fichiers legacy analysés ne supprime une procédure,
 * seuls les fichiers joints individuels sont supprimables.
 *
 * Fichiers joints : pas de table maison (le legacy avait `t16_01_fichiers_joints`
 * + le répertoire physique `_procedure_fichier/`) mais une collection media
 * dédiée. L'interface/trait natifs de spatie/laravel-medialibrary sont utilisés
 * directement, sans le wrapper axn/laravel-medialibrary-helpers : ce dernier est
 * taillé pour du contenu éditorial (bannières/images/featured image en nombre
 * fixe par modèle), alors qu'ici chaque procédure porte un nombre arbitraire de
 * documents, chacun avec son propre titre et sa propre date de révision.
 *
 * @property int $id
 * @property int $client_id
 * @property string $titre
 * @property string|null $description
 * @property bool $visible_client
 * @property Carbon|null $date_creation
 * @property Carbon|null $date_revision
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read User|null $updatedBy
 *
 * @method static ProcedureFactory factory($count = null, $state = [])
 * @method static Builder<static>|Procedure newModelQuery()
 * @method static Builder<static>|Procedure newQuery()
 * @method static Builder<static>|Procedure query()
 * @method static Builder<static>|Procedure whereClientId($value)
 * @method static Builder<static>|Procedure whereCreatedAt($value)
 * @method static Builder<static>|Procedure whereCreatedBy($value)
 * @method static Builder<static>|Procedure whereDateCreation($value)
 * @method static Builder<static>|Procedure whereDateRevision($value)
 * @method static Builder<static>|Procedure whereDescription($value)
 * @method static Builder<static>|Procedure whereId($value)
 * @method static Builder<static>|Procedure whereTitre($value)
 * @method static Builder<static>|Procedure whereUpdatedAt($value)
 * @method static Builder<static>|Procedure whereUpdatedBy($value)
 * @method static Builder<static>|Procedure whereVisibleClient($value)
 *
 * @mixin Model
 * @mixin IdeHelperProcedure
 */
class Procedure extends Model implements HasMedia
{
    /** @use HasFactory<ProcedureFactory> */
    use AuthorableTrait;

    use HasFactory;
    use InteractsWithMedia;

    /**
     * Collection media des fichiers joints (legacy `t16_01_fichiers_joints`).
     *
     * Le titre du document (legacy `titre_fichier`) et sa date de révision
     * (legacy `date_revision`) sont portés par les `custom_properties` du media ;
     * la date d'ajout est le `created_at` fourni nativement par Spatie et le nom
     * d'origine du fichier son `file_name` — rien n'est dupliqué.
     */
    public const COLLECTION_FICHIERS_JOINTS = 'fichiers-joints';

    protected $table = 'procedures';

    protected $fillable = [
        'client_id',
        'titre',
        'description',
        'visible_client',
        'date_creation',
        'date_revision',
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
     * Collection unique de documents attachés à la procédure.
     *
     * Aucune conversion ni miniature n'est déclarée : ce sont des documents
     * bureautiques (le legacy n'imposait d'ailleurs ni type MIME ni extension),
     * pas des images. Le disque est privé (`local`, hors `public/`) : les
     * fichiers ne sont servis que par la route de téléchargement dédiée, qui
     * repasse par la policy — le legacy servait déjà ses fichiers par un script
     * (`procedure_fichier_telechargement.php`), jamais par une URL directe.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_FICHIERS_JOINTS)
            ->useDisk('procedures-fichiers');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Fichiers joints de la procédure, du plus ancien au plus récent.
     */
    public function fichiersJoints(): MediaCollection
    {
        return $this->getMedia(self::COLLECTION_FICHIERS_JOINTS)
            ->sortBy('created_at')
            ->values();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visible_client' => 'boolean',
            'description' => 'encrypted',
            'date_creation' => 'date',
            'date_revision' => 'date',
        ];
    }
}
