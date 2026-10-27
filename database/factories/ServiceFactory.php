<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'nom' => fake()->randomElement(['Comptabilité', 'Direction', 'Production', 'Commercial', 'Informatique']),
        ];
    }
}
