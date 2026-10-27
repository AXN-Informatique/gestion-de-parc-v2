<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FamilleListe;
use Database\Factories\ListeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Table générique des listes du référentiel (legacy `t00_liste`).
 *
 * Décision D13 : la table générique est conservée (plutôt qu'éclatée en une table
 * par famille) afin de préserver les ids sources, référencés par 13 colonnes FK
 * réparties sur 9 tables dont 6 relèvent du domaine inventaire, non encore migré.
 *
 * @property int $id
 * @property FamilleListe $famille
 * @property string|null $code
 * @property string $libelle
 * @property int $ordre
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read User|null $createdBy
 * @property-read Collection<int, Ecran> $ecrans
 * @property-read int|null $ecrans_count
 * @property-read Collection<int, Logiciel> $logiciels
 * @property-read int|null $logiciels_count
 * @property-read Collection<int, ModeleImprimante> $modelesImprimantesParMarque
 * @property-read int|null $modeles_imprimantes_par_marque_count
 * @property-read Collection<int, ModeleImprimante> $modelesImprimantesParTechnologie
 * @property-read int|null $modeles_imprimantes_par_technologie_count
 * @property-read Collection<int, ModelePoste> $modelesPostesParMarque
 * @property-read int|null $modeles_postes_par_marque_count
 * @property-read Collection<int, ModelePoste> $modelesPostesParType
 * @property-read int|null $modeles_postes_par_type_count
 * @property-read Collection<int, Peripherique> $peripheriquesParMarque
 * @property-read int|null $peripheriques_par_marque_count
 * @property-read Collection<int, Peripherique> $peripheriquesParType
 * @property-read int|null $peripheriques_par_type_count
 * @property-read Collection<int, TypePosteAvecEcran> $typesPostesAvecEcran
 * @property-read int|null $types_postes_avec_ecran_count
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Liste actifs()
 * @method static Builder<static>|Liste actifsOuCourant(array|int|null $idCourant)
 * @method static ListeFactory factory($count = null, $state = [])
 * @method static Builder<static>|Liste newModelQuery()
 * @method static Builder<static>|Liste newQuery()
 * @method static Builder<static>|Liste onlyTrashed()
 * @method static Builder<static>|Liste ordonnes()
 * @method static Builder<static>|Liste pourFamille(FamilleListe $famille)
 * @method static Builder<static>|Liste query()
 * @method static Builder<static>|Liste whereCode($value)
 * @method static Builder<static>|Liste whereCreatedAt($value)
 * @method static Builder<static>|Liste whereCreatedBy($value)
 * @method static Builder<static>|Liste whereDeletedAt($value)
 * @method static Builder<static>|Liste whereFamille($value)
 * @method static Builder<static>|Liste whereId($value)
 * @method static Builder<static>|Liste whereLibelle($value)
 * @method static Builder<static>|Liste whereOrdre($value)
 * @method static Builder<static>|Liste whereUpdatedAt($value)
 * @method static Builder<static>|Liste whereUpdatedBy($value)
 * @method static Builder<static>|Liste withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Liste withoutTrashed()
 * @method static Builder<static>|Liste withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperListe
 */
class Liste extends ModeleReferentiel
{
    /** @use HasFactory<ListeFactory> */
    use HasFactory;

    protected $fillable = [
        'famille',
        'code',
        'libelle',
        'ordre',
    ];

    /**
     * Modèles de postes rattachés à cet item en tant que marque
     * (legacy `t14_poste_modele.id_marque_fk`).
     */
    public function modelesPostesParMarque(): HasMany
    {
        return $this->hasMany(ModelePoste::class, 'marque_id');
    }

    /**
     * Modèles de postes rattachés à cet item en tant que type de poste
     * (legacy `t14_poste_modele.id_type_poste_fk`).
     */
    public function modelesPostesParType(): HasMany
    {
        return $this->hasMany(ModelePoste::class, 'type_poste_id');
    }

    /**
     * Modèles d'imprimantes rattachés à cet item en tant que marque
     * (legacy `t11_imprimante_modele.id_marque_imprimante_fk`).
     */
    public function modelesImprimantesParMarque(): HasMany
    {
        return $this->hasMany(ModeleImprimante::class, 'marque_id');
    }

    /**
     * Modèles d'imprimantes rattachés à cet item en tant que technologie
     * (legacy `t11_imprimante_modele.id_technologie_imprimante_fk`).
     */
    public function modelesImprimantesParTechnologie(): HasMany
    {
        return $this->hasMany(ModeleImprimante::class, 'technologie_id');
    }

    /**
     * Écrans rattachés à cet item en tant que marque
     * (legacy `t09_ecran.id_marque_ecran_fk`).
     */
    public function ecrans(): HasMany
    {
        return $this->hasMany(Ecran::class, 'marque_id');
    }

    /**
     * Périphériques rattachés à cet item en tant que type
     * (legacy `t13_peripherique.id_type_peripherique_fk`).
     */
    public function peripheriquesParType(): HasMany
    {
        return $this->hasMany(Peripherique::class, 'type_id');
    }

    /**
     * Périphériques rattachés à cet item en tant que marque
     * (legacy `t13_peripherique.id_marque_peripherique_fk`).
     */
    public function peripheriquesParMarque(): HasMany
    {
        return $this->hasMany(Peripherique::class, 'marque_id');
    }

    /**
     * Logiciels rattachés à cet item en tant qu'éditeur
     * (legacy `t08_logiciel.id_editeur_fk`).
     */
    public function logiciels(): HasMany
    {
        return $this->hasMany(Logiciel::class, 'editeur_id');
    }

    /**
     * Inscription de ce type de poste dans la liste blanche « écran obligatoire »
     * (legacy `type_poste_avec_ecran.id_type_poste_fk`).
     */
    public function typesPostesAvecEcran(): HasMany
    {
        return $this->hasMany(TypePosteAvecEcran::class, 'type_poste_id');
    }

    /**
     * Restreint la requête à une famille.
     */
    public function scopePourFamille(Builder $query, FamilleListe $famille): void
    {
        $query->where('famille', $famille->value);
    }

    /**
     * Tri des listes de saisie.
     *
     * Le legacy trie en `ORDER BY ordre, libelle` (modele_poste.php:88 et 10 autres
     * emplacements) alors que `ordre` vaut 0 pour la quasi-totalité des lignes (le
     * JS force 0 quand le champ est vide) : les items explicitement ordonnés
     * (`PC` = 10, `Portable` = 20…) se retrouvaient donc APRÈS tous les items à 0.
     *
     * Décision D8 : l'intention est rétablie — les items porteurs d'un ordre
     * explicite passent devant, les autres restent triés par libellé.
     */
    public function scopeOrdonnes(Builder $query): void
    {
        $query
            ->orderByRaw('CASE WHEN ordre IS NULL OR ordre = 0 THEN 1 ELSE 0 END')
            ->orderBy('ordre')
            ->orderBy('libelle');
    }

    public function libelleComplet(): string
    {
        return $this->libelle;
    }

    /**
     * Options d'un `<select>` pour une famille : id => libellé.
     *
     * Applique RT-4d : les items archivés sont exclus, sauf la valeur courante.
     * Un tableau d'identifiants permet de couvrir en une requête les valeurs
     * courantes de toutes les lignes d'un écran de liste.
     *
     * @param  int|array<int, int|null>|null  $idCourant
     * @return array<int, string>
     */
    public static function optionsPour(FamilleListe $famille, int|array|null $idCourant = null): array
    {
        return self::query()
            ->pourFamille($famille)
            ->actifsOuCourant($idCourant)
            ->ordonnes()
            ->pluck('libelle', 'id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'famille' => FamilleListe::class,
            'ordre' => 'integer',
        ];
    }
}
