<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\TypePoste;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModelePoste>
 */
class ModelePosteFactory extends Factory
{
    protected $model = ModelePoste::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'marque_id' => Marque::factory(),
            'type_poste_id' => TypePoste::factory(),
            'modele' => fake()->unique()->bothify('Optiplex ####'),
        ];
    }
}
