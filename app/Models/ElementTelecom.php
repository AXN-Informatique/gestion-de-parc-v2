<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Authorable;
use Database\Factories\ElementTelecomFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Élément télécom d'un client — ligne, autocommutateur, abonnement…
 * (table legacy déjà nommée `elements_telecom`).
 *
 * La plus simple des trois entités du matériel spécifique client : aucun champ
 * chiffré côté legacy, pas d'adresse IP.
 *
 * Un élément télécom s'ajoute et se supprime définitivement depuis la fiche client
 * (ni archivage, ni modification). Sa suppression détache les demandes d'intervention
 * qui le référençaient.
 *
 * @property int $id
 * @property int $client_id
 * @property string|null $libelle
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property-read Client|null $client
 * @property-read User|null $createdBy
 * @property-read Collection<int, DemandeIntervention> $demandesInterventions
 * @property-read int|null $demandes_interventions_count
 * @property-read User|null $updatedBy
 *
 * @method static ElementTelecomFactory factory($count = null, $state = [])
 * @method static Builder<static>|ElementTelecom newModelQuery()
 * @method static Builder<static>|ElementTelecom newQuery()
 * @method static Builder<static>|ElementTelecom query()
 * @method static Builder<static>|ElementTelecom whereClientId($value)
 * @method static Builder<static>|ElementTelecom whereCreatedAt($value)
 * @method static Builder<static>|ElementTelecom whereCreatedBy($value)
 * @method static Builder<static>|ElementTelecom whereId($value)
 * @method static Builder<static>|ElementTelecom whereLibelle($value)
 * @method static Builder<static>|ElementTelecom whereUpdatedAt($value)
 * @method static Builder<static>|ElementTelecom whereUpdatedBy($value)
 *
 * @mixin Model
 * @mixin IdeHelperElementTelecom
 */
class ElementTelecom extends Model
{
    use Authorable;

    /** @use HasFactory<ElementTelecomFactory> */
    use HasFactory;

    protected $table = 'elements_telecom';

    protected $fillable = [
        'client_id',
        'libelle',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Demandes d'intervention portant sur cet élément télécom — remplace la FK
     * legacy `t95_demande_intervention.id_element_telecom_fk`, devenue la
     * relation polymorphique `elementable` en Phase 7.
     */
    public function demandesInterventions(): MorphMany
    {
        return $this->morphMany(DemandeIntervention::class, 'elementable');
    }

    protected static function booted(): void
    {
        // La relation `elementable` est polymorphique, sans clé étrangère : on
        // détache soi-même les demandes pour ne pas laisser de référence orpheline.
        static::deleting(function (self $elementTelecom): void {
            $elementTelecom->demandesInterventions()->update([
                'elementable_type' => null,
                'elementable_id' => null,
            ]);
        });
    }
}
