<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\IntervenantIntervention;
use App\Models\Intervention;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntervenantIntervention>
 */
class IntervenantInterventionFactory extends Factory
{
    protected $model = IntervenantIntervention::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Laissé à null par défaut, comme toutes les lignes reprises du
            // legacy : le personnel AXN (`t98_intervenant`) n'est importé dans
            // `users` par aucune phase de la migration.
            'intervenant_id' => null,
            'intervention_id' => Intervention::factory(),
            'duree_bureau_minutes' => fake()->randomElement([0, 15, 30, 60, 90]),
            'duree_site_minutes' => fake()->randomElement([0, 30, 60, 120, 240]),
        ];
    }

    /**
     * Ligne de régularisation : le legacy accepte des temps négatifs, saisis
     * pour corriger un cumul erroné.
     */
    public function regularisation(): self
    {
        return $this->state([
            'duree_bureau_minutes' => -30,
            'duree_site_minutes' => 0,
        ]);
    }
}
