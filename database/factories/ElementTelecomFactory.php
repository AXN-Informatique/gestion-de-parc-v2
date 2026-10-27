<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\ElementTelecom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ElementTelecom>
 */
class ElementTelecomFactory extends Factory
{
    protected $model = ElementTelecom::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'libelle' => fake()->randomElement(['Standard téléphonique', 'Ligne analogique', 'Accès SIP', 'Fibre', 'Poste DECT']).' '.fake()->unique()->numerify('##'),
        ];
    }
}
