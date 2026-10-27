<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Procedure>
 */
class ProcedureFactory extends Factory
{
    protected $model = Procedure::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'titre' => fake()->sentence(4),
            'description' => fake()->paragraphs(3, true),
            'visible_client' => false,
            'date_creation' => fake()->dateTimeBetween('-10 years')->format('Y-m-d'),
            'date_revision' => null,
        ];
    }

    public function visibleClient(): self
    {
        return $this->state(['visible_client' => true]);
    }
}
