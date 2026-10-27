<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\DemandeIntervention;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DemandeIntervention>
 */
class DemandeInterventionFactory extends Factory
{
    protected $model = DemandeIntervention::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'titre' => fake()->sentence(5),
            'numero_ticket_client' => fake()->unique()->numberBetween(1, 100000),
            // Par défaut, aucun élément du parc rattaché : c'est le cas
            // majoritaire côté legacy (25313 demandes sur 46021).
            'elementable_type' => null,
            'elementable_id' => null,
            'date_demande' => fake()->dateTimeBetween('-5 years')->format('Y-m-d'),
            'nom_demandeur' => fake()->name(),
            'service_id' => null,
            'numero_affaire' => null,
            'lieu_intervention' => fake()->city(),
            'site_geographique' => null,
            // Vocabulaire fermé du legacy (`probleme`).
            'objet' => fake()->randomElement(['Mineur', 'Majeur', 'Bloquant', 'Préventif']),
            'description' => fake()->paragraph(),
            'validee_par_administrateur' => true,
            'demandeur_axn' => null,
            'duree_totale_minutes' => 0,
            'etat_id' => null,
        ];
    }

    /**
     * Demande pas encore lue/validée par l'administrateur client (mode
     * « client complexe » du legacy).
     */
    public function nonValidee(): self
    {
        return $this->state(['validee_par_administrateur' => false]);
    }
}
