<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\ObjetCompteRendu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ObjetCompteRendu>
 */
class ObjetCompteRenduFactory extends Factory
{
    protected $model = ObjetCompteRendu::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            // Valeurs reprises du jeu réel (legacy `t19_objets_compte_rendu`),
            // qui tient en 5 lignes : une nomenclature courte, définie par client.
            'libelle' => fake()->unique()->randomElement([
                'Analyse',
                'Prise en main utilisateur',
                'Développement',
                'Mise à jour des données',
                'Dev et deploy',
            ]),
        ];
    }
}
