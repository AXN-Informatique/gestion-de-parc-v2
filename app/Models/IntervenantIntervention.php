<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\IntervenantInterventionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Temps passé par un intervenant AXN sur une intervention
 * (legacy `t97_intervenant_tache`).
 *
 * Ce n'est pas un pivot pur — la ligne porte ses propres données (temps bureau
 * et temps site, saisis séparément) et alimente le total de l'intervention —
 * d'où un vrai modèle, comme PosteProtocole en Phase 3, plutôt qu'un
 * `belongsToMany` avec `withPivot`.
 *
 * Pas d'AuthorableTrait, en cohérence avec la migration : c'est une ligne de
 * saisie de temps déjà rattachée à une personne (`intervenant_id`), pas une
 * ressource éditée pour elle-même. L'intervention parente, elle, porte ses
 * auteurs.
 *
 * `intervenant_id` était NULL sur toutes les lignes reprises du legacy à
 * l'import (Phase 7, `t98_intervenant` pas encore repris dans `users`) ; il a
 * été backfillé le 2026-09-22 par `php artisan intervenants:import`, en même
 * temps que `clients.intervenant_validateur_id` et `procedures.created_by`.
 *
 * Saisie ouverte depuis le 2026-09-23 (`InterventionIntervenantsController`) :
 * une ligne créée depuis l'écran porte son intervenant dès l'origine.
 *
 * @property int $id
 * @property int|null $intervenant_id
 * @property int $intervention_id
 * @property int $duree_bureau_minutes
 * @property int $duree_site_minutes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $intervenant
 * @property-read Intervention $intervention
 *
 * @method static IntervenantInterventionFactory factory($count = null, $state = [])
 * @method static Builder<static>|IntervenantIntervention newModelQuery()
 * @method static Builder<static>|IntervenantIntervention newQuery()
 * @method static Builder<static>|IntervenantIntervention query()
 * @method static Builder<static>|IntervenantIntervention whereCreatedAt($value)
 * @method static Builder<static>|IntervenantIntervention whereDureeBureauMinutes($value)
 * @method static Builder<static>|IntervenantIntervention whereDureeSiteMinutes($value)
 * @method static Builder<static>|IntervenantIntervention whereId($value)
 * @method static Builder<static>|IntervenantIntervention whereIntervenantId($value)
 * @method static Builder<static>|IntervenantIntervention whereInterventionId($value)
 * @method static Builder<static>|IntervenantIntervention whereUpdatedAt($value)
 *
 * @mixin Model
 * @mixin IdeHelperIntervenantIntervention
 */
class IntervenantIntervention extends Model
{
    /** @use HasFactory<IntervenantInterventionFactory> */
    use HasFactory;

    protected $table = 'intervenants_interventions';

    protected $fillable = [
        'intervenant_id',
        'intervention_id',
        'duree_bureau_minutes',
        'duree_site_minutes',
    ];

    /**
     * Intervenant AXN ayant passé ce temps (legacy `id_intervenant_fk` vers
     * `t98_intervenant`). Backfillé sur les lignes reprises du legacy par
     * `php artisan intervenants:import` (2026-09-22) ; renseigné dès la
     * création sur les lignes saisies depuis l'écran d'édition.
     */
    public function intervenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'intervenant_id');
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(Intervention::class);
    }

    /**
     * Temps total de cette ligne de saisie (bureau + site), en minutes.
     *
     * Le temps de trajet n'entre pas ici : il est porté par l'intervention
     * elle-même, une seule fois, pas par intervenant.
     */
    public function dureeMinutes(): int
    {
        return $this->duree_bureau_minutes + $this->duree_site_minutes;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duree_bureau_minutes' => 'integer',
            'duree_site_minutes' => 'integer',
        ];
    }
}
