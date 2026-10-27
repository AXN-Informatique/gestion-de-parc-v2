<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Imprimante;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Imprimante>
 */
class ImprimanteFactory extends Factory
{
    protected $model = Imprimante::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'site_id' => null,
            'modele_imprimante_id' => null,
            'nom' => 'Imprimante '.fake()->unique()->word(),
            'chemin_reseau' => '\\\\serveur\\'.fake()->word(),
            'numero_serie' => fake()->bothify('??######'),
            'commentaires' => fake()->sentence(),
        ];
    }
}
