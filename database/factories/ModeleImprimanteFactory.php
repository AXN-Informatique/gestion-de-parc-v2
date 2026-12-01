<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Marque;
use App\Models\ModeleImprimante;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModeleImprimante>
 */
class ModeleImprimanteFactory extends Factory
{
    protected $model = ModeleImprimante::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'marque_id' => Marque::factory(),
            'modele' => fake()->unique()->bothify('OfficeJet ####'),
            'technologie_id' => null,
            'couleur' => false,
        ];
    }
}
