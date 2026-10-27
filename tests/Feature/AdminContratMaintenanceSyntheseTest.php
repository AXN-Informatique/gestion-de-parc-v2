<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;

/*
|--------------------------------------------------------------------------
| Suivi du solde d'un contrat de maintenance — jauge de synthèse
|--------------------------------------------------------------------------
|
| Dernier écran de la maquette « Console Parc AXN » jamais implémenté : la
| liste de définitions dense laissait le chiffre important (solde restant)
| avec le même poids visuel qu'un champ secondaire. Remplacée par un gros
| nombre + une jauge, calculés à partir du dernier mois de
| historiques_solde_contrat_maintenance (jamais recalculés à la volée par
| cet écran, cf. CalculSyntheseContratMaintenance).
|
*/

it('affiche le solde restant et le pourcentage consommé du dernier mois connu', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    HistoriqueSoldeContratMaintenance::factory()->for($contrat, 'contratMaintenance')->create([
        'mois' => now()->subMonth()->format('Y-m-01'),
        'solde_debut_minutes' => 600,
        'a_reporter_minutes' => 300,
    ]);
    // Le plus récent doit primer sur un mois plus ancien.
    HistoriqueSoldeContratMaintenance::factory()->for($contrat, 'contratMaintenance')->create([
        'mois' => now()->format('Y-m-01'),
        'solde_debut_minutes' => 540,
        'a_reporter_minutes' => 360,
    ]);

    $content = $this->get(route('admin.clients.contrats-maintenance.synthese', [$client, $contrat]))
        ->assertSuccessful()
        ->getContent();

    // La jauge (bloc du haut) doit porter le mois le plus récent, pas le plus
    // ancien : on l'isole du reste de la page (qui inclut aussi l'historique
    // complet, donc les deux mois) avant de vérifier son contenu.
    $blocJauge = substr($content, (int) strpos($content, 'card-outline card-primary'), 1500);

    expect($blocJauge)
        ->toContain('6h00')
        ->toContain('9h00')
        ->toContain('33 % consommé');
});

it('signale un dépassement en rouge quand le solde à reporter est négatif', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    HistoriqueSoldeContratMaintenance::factory()->for($contrat, 'contratMaintenance')->create([
        'mois' => now()->format('Y-m-01'),
        'solde_debut_minutes' => -75,
        'a_reporter_minutes' => -75,
    ]);

    $content = $this->get(route('admin.clients.contrats-maintenance.synthese', [$client, $contrat]))
        ->assertSuccessful()
        ->getContent();

    expect($content)
        ->toContain('de dépassement')
        ->toContain('text-danger')
        ->toContain('bg-danger');
});

it('affiche un état vide plutôt qu’une jauge quand aucun mois n’est encore calculé', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    $this->get(route('admin.clients.contrats-maintenance.synthese', [$client, $contrat]))
        ->assertSuccessful()
        ->assertSee('Aucun mois calculé pour l’instant');
});
