<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Logiciel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Logiciel>
 */
class LogicielFactory extends Factory
{
    protected $model = Logiciel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'editeur_id' => null,
            'nom' => fake()->unique()->words(2, true),
            'description' => null,
        ];
    }
}
