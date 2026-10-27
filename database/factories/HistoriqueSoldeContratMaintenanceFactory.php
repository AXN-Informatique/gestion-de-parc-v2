<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HistoriqueSoldeContratMaintenance>
 */
class HistoriqueSoldeContratMaintenanceFactory extends Factory
{
    protected $model = HistoriqueSoldeContratMaintenance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contrat_maintenance_id' => ContratMaintenance::factory(),
            // Les soldes sont des durées signées : un solde négatif (heures
            // consommées au-delà du forfait) est un cas courant côté legacy.
            'solde_debut_minutes' => 0,
            'excedent_facture_minutes' => 0,
            'depassement_valide' => false,
            'commentaire_depassement' => null,
            'est_plafonne' => false,
            'a_reporter_minutes' => 0,
            // Toujours le premier jour du mois : c'est ce que représente la
            // colonne (legacy `annee_mois`, varchar "AAAAMM").
            'mois' => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-01'),
        ];
    }
}
