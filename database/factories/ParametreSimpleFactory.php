<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ParametreSimple;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory commune aux paramètres simples : le modèle est fixé par
 * ParametreSimple::newFactory() (`Marque::factory()`, `EtatTache::factory()`…).
 *
 * @extends Factory<ParametreSimple>
 */
class ParametreSimpleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'libelle' => fake()->unique()->words(2, true),
            'ordre' => 0,
        ];
    }

    /**
     * @param  class-string<ParametreSimple>  $modele
     */
    public function pourModele(string $modele): self
    {
        $factory = clone $this;
        $factory->model = $modele;

        return $factory;
    }

    public function ordonne(int $ordre): self
    {
        return $this->state(['ordre' => $ordre]);
    }

    /**
     * Le modèle n'est pas porté par une propriété figée de la classe : il doit
     * survivre à chaque nouvelle instance créée par les méthodes de la factory.
     */
    protected function newInstance(array $arguments = []): static
    {
        $factory = parent::newInstance($arguments);
        $factory->model = $this->model;

        return $factory;
    }
}
