<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Models\Liste;
use App\Models\Peripherique;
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
            'type_id' => Liste::factory()->famille(FamilleListe::TypePeripherique),
            'marque_id' => Liste::factory()->famille(FamilleListe::Marque),
            'caracteristiques' => null,
        ];
    }
}
