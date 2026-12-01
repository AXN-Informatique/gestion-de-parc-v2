<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Marque;
use App\Models\Peripherique;
use App\Models\TypePeripherique;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Peripherique>
 */
class PeripheriqueFactory extends Factory
{
    protected $model = Peripherique::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type_id' => TypePeripherique::factory(),
            'marque_id' => Marque::factory(),
            'caracteristiques' => null,
        ];
    }
}
