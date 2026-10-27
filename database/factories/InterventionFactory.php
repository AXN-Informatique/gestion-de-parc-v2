<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Intervention>
 */
class InterventionFactory extends Factory
{
    protected $model = Intervention::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'demande_intervention_id' => DemandeIntervention::factory(),
            'numero_sequence' => 1,
            'date_realisation' => fake()->dateTimeBetween('-5 years')->format('Y-m-d'),
            // Vocabulaire fermé du legacy (`sujet`).
            'sujet' => fake()->randomElement(['Matériel', 'Réseau', 'Logiciel', 'Utilisateur']),
            'est_installation' => false,
            'est_maintenance' => true,
            'est_formation' => false,
            'client_logiciel_id' => null,
            'objet_compte_rendu_id' => null,
            'compte_rendu' => fake()->paragraph(),
            'duree_trajet_minutes' => fake()->randomElement([0, 15, 30, 45, 60]),
            'pieces_vendues' => null,
            'commentaire_interne' => null,
            // Le legacy ne renseigne ces deux champs qu'à l'envoi effectif de la
            // fiche par e-mail : 50670 lignes sur 54466 sont vides.
            'date_envoi_mail' => null,
            'destinataires_mail' => null,
            'site_id' => null,
            'contrat_maintenance_id' => null,
            'hors_decompte_contrat_maintenance' => false,
        ];
    }

    /**
     * Intervention explicitement sortie du décompte du contrat de maintenance.
     */
    public function horsContratMaintenance(): self
    {
        return $this->state(['hors_decompte_contrat_maintenance' => true]);
    }
}
