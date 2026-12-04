<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;

/*
|--------------------------------------------------------------------------
| Module « Contrats de maintenance » tous clients + aperçu sur la fiche client
|--------------------------------------------------------------------------
*/

it('liste les contrats de tous les clients avec filtres client et actifs', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $a = Client::factory()->create(['raison_sociale' => 'Alpha Industrie']);
    $b = Client::factory()->create(['raison_sociale' => 'Bravo Services']);
    ContratMaintenance::factory()->for($a)->create([
        'id' => 11, // hors id 1 (contrat « hors CM », exclu)
        'numero_contrat' => 'CM-ALPHA',
        'date_debut' => now()->subMonth(),
        'date_fin' => now()->addMonths(6),
    ]);
    ContratMaintenance::factory()->for($b)->create([
        'id' => 12, // hors id 1 (contrat « hors CM », exclu)
        'numero_contrat' => 'CM-BRAVO',
        'date_debut' => now()->subYears(3),
        'date_fin' => now()->subYears(2),
    ]);

    $this->get(route('admin.clients.tous-contrats-maintenance.list'))
        ->assertSuccessful()
        ->assertSee('CM-ALPHA')
        ->assertSee('CM-BRAVO');

    $this->get(route('admin.clients.tous-contrats-maintenance.list', ['s' => ['groupe' => 'en_cours'], 'as' => 1]))
        ->assertSuccessful()
        ->assertSee('CM-ALPHA')
        ->assertDontSee('CM-BRAVO');

    $this->get(route('admin.clients.tous-contrats-maintenance.list', ['s' => ['client' => 'Bravo'], 'as' => 1]))
        ->assertSuccessful()
        ->assertSee('CM-BRAVO')
        ->assertDontSee('CM-ALPHA');

    $this->get(route('admin.clients.tous-contrats-maintenance.list', ['o' => ['client_raison_sociale' => -1]]))
        ->assertSuccessful();
});

it('expose le module dans le menu', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.clients.list'))
        ->assertSuccessful()
        ->assertSee(route('admin.clients.tous-contrats-maintenance.list'), false);
});

it('n’aperçoit que les contrats actifs sur la fiche client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    ContratMaintenance::factory()->for($client)->create([
        'id' => 13, // hors id 1 (contrat « hors CM », exclu)
        'numero_contrat' => 'CM-ACTIF',
        'date_debut' => now()->subMonth(),
        'date_fin' => now()->addMonths(6),
    ]);
    ContratMaintenance::factory()->for($client)->create([
        'id' => 14, // hors id 1 (contrat « hors CM », exclu)
        'numero_contrat' => 'CM-ECHU',
        'date_debut' => now()->subYears(3),
        'date_fin' => now()->subYears(2),
    ]);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('apercu-contrats-maintenance')
        ->assertSee('CM-ACTIF')
        ->assertDontSee('CM-ECHU')
        ->assertSee('Voir tous les contrats');
});
