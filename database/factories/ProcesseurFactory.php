<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Processeur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Processeur>
 */
class ProcesseurFactory extends Factory
{
    protected $model = Processeur::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nom' => 'Intel Core i'.fake()->numberBetween(3, 9).' '.fake()->unique()->numerify('####U'),
            'compatible_windows_11' => false,
        ];
    }

    public function compatibleWindows11(): self
    {
        return $this->state(['compatible_windows_11' => true]);
    }
}
