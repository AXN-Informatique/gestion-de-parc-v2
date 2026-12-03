<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TypeParametreSimple;
use Database\Factories\ParametreSimpleFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

/**
 * Classe de base des paramètres simples du référentiel : un libellé et un ordre,
 * une table par paramètre (voir App\Enums\TypeParametreSimple).
 *
 * Ces tables sont issues de l'éclatement de la table générique legacy
 * `t00_liste` : `legacy_id` conserve l'ancien `id_liste`, seul moyen pour les
 * commandes d'import de rattacher les fiches à leur nouvel identifiant.
 *
 * @property int $id
 * @property int|null $legacy_id
 * @property string $libelle
 * @property int $ordre
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 *
 * @method static Builder<static> actifs()
 * @method static Builder<static> actifsOuCourant(array|int|null $idCourant)
 * @method static Builder<static> ordonnes()
 */
abstract class ParametreSimple extends ModeleReferentiel
{
    /** @use HasFactory<ParametreSimpleFactory> */
    use HasFactory;

    protected $fillable = [
        'libelle',
        'ordre',
    ];

    /**
     * Type de paramètre porté par le modèle.
     */
    abstract public static function type(): TypeParametreSimple;

    public function getTable(): string
    {
        return static::type()->table();
    }

    public function libelleComplet(): string
    {
        return $this->libelle;
    }

    /**
     * Tri des listes de saisie : celui de la liste d'administration, réglé par
     * glisser-déposer. À ordre égal (élément restauré), le libellé départage.
     *
     * L'import renumérote l'ordre legacy de 1 à N selon la décision D8 (éléments
     * ordonnés d'abord, puis par libellé) : le legacy triait en
     * `ORDER BY ordre, libelle` avec `ordre` à 0 pour la quasi-totalité des
     * lignes, ce qui rejetait les éléments explicitement ordonnés en fin de liste.
     */
    #[Scope]
    protected function ordonnes(Builder $query): void
    {
        $query
            ->orderBy('ordre')
            ->orderBy('libelle');
    }

    /**
     * Options d'un `<select>` : id => libellé.
     *
     * Applique RT-4d : les éléments archivés sont exclus, sauf la valeur courante.
     * Un tableau d'identifiants permet de couvrir en une requête les valeurs
     * courantes de toutes les lignes d'un écran de liste.
     *
     * @param  int|array<int, int|null>|null  $idCourant
     * @return array<int, string>
     */
    public static function options(int|array|null $idCourant = null): array
    {
        return static::query()
            ->actifsOuCourant($idCourant)
            ->ordonnes()
            ->pluck('libelle', 'id')
            ->all();
    }

    /**
     * Correspondance ancien `id_liste` => identifiant, pour les commandes d'import.
     *
     * @return array<int, int>
     */
    public static function correspondanceLegacy(): array
    {
        return static::withTrashed()
            ->whereNotNull('legacy_id')
            ->pluck('id', 'legacy_id')
            ->all();
    }

    protected static function newFactory(): ParametreSimpleFactory
    {
        return ParametreSimpleFactory::new()->pourModele(static::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
        ];
    }
}
