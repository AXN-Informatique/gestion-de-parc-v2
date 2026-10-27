<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\ElementReseau;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ElementReseau>
 */
class ElementReseauFactory extends Factory
{
    protected $model = ElementReseau::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'libelle' => fake()->randomElement(['Switch', 'Routeur', 'Borne Wi-Fi', 'Pare-feu', 'Onduleur']).' '.fake()->unique()->numerify('##'),
            'caracteristiques' => fake()->sentence(),
            'adresse_ip' => fake()->ipv4(),
        ];
    }
}
