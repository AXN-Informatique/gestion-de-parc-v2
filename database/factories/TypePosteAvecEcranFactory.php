<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Models\Liste;
use App\Models\TypePosteAvecEcran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TypePosteAvecEcran>
 */
class TypePosteAvecEcranFactory extends Factory
{
    protected $model = TypePosteAvecEcran::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type_poste_id' => Liste::factory()->famille(FamilleListe::TypePoste),
        ];
    }
}
