<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Models\Liste;
use App\Models\ModelePoste;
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
            'marque_id' => Liste::factory()->famille(FamilleListe::Marque),
            'type_poste_id' => Liste::factory()->famille(FamilleListe::TypePoste),
            'modele' => fake()->unique()->bothify('Optiplex ####'),
        ];
    }
}
