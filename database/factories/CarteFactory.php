<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Carte;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carte>
 */
class CarteFactory extends Factory
{
    protected $model = Carte::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => fake()->unique()->words(2, true),
            'debit' => fake()->randomElement(['100 Mb', '1 Gb', null]),
        ];
    }
}
