<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Models\Liste;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Liste>
 */
class ListeFactory extends Factory
{
    protected $model = Liste::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'famille' => FamilleListe::Marque,
            'code' => null,
            'libelle' => fake()->unique()->words(2, true),
            'ordre' => 0,
        ];
    }

    public function famille(FamilleListe $famille): self
    {
        return $this->state(['famille' => $famille]);
    }

    public function ordonne(int $ordre): self
    {
        return $this->state(['ordre' => $ordre]);
    }
}
