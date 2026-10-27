<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Models\Ecran;
use App\Models\Liste;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ecran>
 */
class EcranFactory extends Factory
{
    protected $model = Ecran::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'marque_id' => Liste::factory()->famille(FamilleListe::Marque),
            'modele' => fake()->unique()->bothify('??-####'),
            'taille' => fake()->randomElement(['19"', '24"', null]),
        ];
    }
}
