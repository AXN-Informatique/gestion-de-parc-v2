<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\Logiciel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClientLogiciel>
 */
class ClientLogicielFactory extends Factory
{
    protected $model = ClientLogiciel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'logiciel_id' => Logiciel::factory(),
            'numero_serie' => fake()->bothify('#####-#####-#####'),
            'date_achat' => fake()->dateTimeBetween('-10 years')->format('Y-m-d'),
            'type_licence_id' => null,
            'nombre_licences' => fake()->numberBetween(1, 50),
            'commentaires' => fake()->sentence(),
        ];
    }
}
