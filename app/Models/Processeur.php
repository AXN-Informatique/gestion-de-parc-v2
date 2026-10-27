<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProcesseurFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Processeurs du référentiel (legacy `t04_processeur`).
 *
 * Décision D15 : la colonne `compatible_windows_11` (ajoutée en v2.0.10,
 * CHANGELOG_db.md:35-36, ticket #18279) est reprise telle quelle, sans règle
 * métier associée — aucun code legacy ne l'exploite, elle n'est qu'affichée.
 * Elle devient en revanche saisissable dès la création (le legacy imposait de
 * créer puis modifier, R04-1 : simple limitation d'implémentation).
 *
 * @property int $id
 * @property string $nom
 * @property bool $compatible_windows_11
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $deleted_at
 * @property-read bool $actif
 * @property-read User|null $createdBy
 * @property-read User|null $updatedBy
 *
 * @method static Builder<static>|Processeur actifs()
 * @method static Builder<static>|Processeur actifsOuCourant(array|int|null $idCourant)
 * @method static ProcesseurFactory factory($count = null, $state = [])
 * @method static Builder<static>|Processeur newModelQuery()
 * @method static Builder<static>|Processeur newQuery()
 * @method static Builder<static>|Processeur onlyTrashed()
 * @method static Builder<static>|Processeur query()
 * @method static Builder<static>|Processeur whereCompatibleWindows11($value)
 * @method static Builder<static>|Processeur whereCreatedAt($value)
 * @method static Builder<static>|Processeur whereCreatedBy($value)
 * @method static Builder<static>|Processeur whereDeletedAt($value)
 * @method static Builder<static>|Processeur whereId($value)
 * @method static Builder<static>|Processeur whereNom($value)
 * @method static Builder<static>|Processeur whereUpdatedAt($value)
 * @method static Builder<static>|Processeur whereUpdatedBy($value)
 * @method static Builder<static>|Processeur withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Processeur withoutTrashed()
 * @method static Builder<static>|Processeur withoutTrashedExcept($exceptId = null)
 *
 * @mixin Model
 * @mixin IdeHelperProcesseur
 */
class Processeur extends ModeleReferentiel
{
    /** @use HasFactory<ProcesseurFactory> */
    use HasFactory;

    protected $fillable = [
        'nom',
        'compatible_windows_11',
    ];

    public function libelleComplet(): string
    {
        return $this->nom;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'compatible_windows_11' => 'boolean',
        ];
    }
}
