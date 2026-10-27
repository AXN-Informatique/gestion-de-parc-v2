<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FamilleListe;
use App\Enums\ModeEnvoiCompteRendu;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Liste;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContratMaintenance>
 */
class ContratMaintenanceFactory extends Factory
{
    protected $model = ContratMaintenance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dateDebut = fake()->dateTimeBetween('-5 years', '-1 month');
        $dureeMois = fake()->randomElement([12, 24, 36]);

        return [
            'client_id' => Client::factory(),
            'numero_contrat' => fake()->numerify('#####'),
            'intitule' => fake()->words(3, true),
            'date_debut' => $dateDebut->format('Y-m-d'),
            'duree_mois' => $dureeMois,
            'date_fin' => (clone $dateDebut)->modify("+{$dureeMois} months")->format('Y-m-d'),
            'type_id' => Liste::factory()->famille(FamilleListe::TypeContratMaintenance),
            'etat_id' => Liste::factory()->famille(FamilleListe::EtatContratMaintenance),
            'commentaire_contractuel' => null,
            'commentaire_interne' => null,
            'email_envoi_compte_rendu' => fake()->safeEmail(),
            // 10 heures de forfait mensuel par défaut.
            'duree_forfait_minutes' => 600,
            'prix_unitaire_ht' => null,
            'prix_forfait' => fake()->randomFloat(2, 50, 500),
            'prix_heure_hors_forfait' => fake()->randomFloat(2, 50, 150),
            'periodicite_id' => null,
            'paiement_id' => null,
            'depassement_autorise_minutes' => 1200,
            'est_plafonne' => true,
            'plafond_minutes' => 1200,
            'solde_initial_minutes' => 0,
            'mode_envoi' => ModeEnvoiCompteRendu::LienMail,
            'acces_telemaintenance' => false,
            'depassement_facturable' => true,
        ];
    }
}
