<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;

/*
|--------------------------------------------------------------------------
| Liste des clients (admin)
|--------------------------------------------------------------------------
|
| Couvre la portée de l'écran depuis le remplacement de l'indicateur `actif`
| par l'archivage (soft delete) : la liste principale ne montre plus que les
| clients actifs, les clients archivés ayant leur propre écran. Reprend, sous
| le nouveau mécanisme, ce que couvrait le filtre de statut de la barre
| d'outils.
|
*/

it('affiche les clients actifs et masque les archivés', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Client::factory()->create(['raison_sociale' => 'Client actif']);
    Client::factory()->trashed()->create(['raison_sociale' => 'Client archivé']);

    $this->get(route('admin.clients.list'))
        ->assertSuccessful()
        ->assertSee('Client actif')
        ->assertDontSee('Client archivé');
});

it('affiche les clients archivés sur l’écran des archives', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Client::factory()->create(['raison_sociale' => 'Client actif']);
    Client::factory()->trashed()->create(['raison_sociale' => 'Client archivé']);

    $this->get(route('admin.clients.archives'))
        ->assertSuccessful()
        ->assertSee('Client archivé')
        ->assertDontSee('Client actif');
});

it('affiche le statut du contrat le plus proche de l’échéance', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => 'Garage Moreau']);
    ContratMaintenance::factory()->for($client)->create([
        'date_debut' => now()->subYear(),
        'date_fin' => now()->addDays(10),
    ]);

    $this->get(route('admin.clients.list'))
        ->assertSuccessful()
        ->assertSee('Échéance proche');
});

it('affiche « aucun contrat » pour un client sans contrat de maintenance', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Client::factory()->create(['raison_sociale' => 'Étude Notariale Voisin']);

    $this->get(route('admin.clients.list'))
        ->assertSuccessful()
        ->assertSee('Aucun contrat');
});

it('filtre les clients dont un contrat arrive à échéance sous 30 jours', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $clientAvecEcheance = Client::factory()->create(['raison_sociale' => 'Garage Moreau']);
    ContratMaintenance::factory()->for($clientAvecEcheance)->create(['date_fin' => now()->addDays(10)]);

    $clientSansEcheance = Client::factory()->create(['raison_sociale' => 'Cabinet Lemoine']);
    ContratMaintenance::factory()->for($clientSansEcheance)->create(['date_fin' => now()->addYear()]);

    $this->get(route('admin.clients.list', ['s' => ['a_renouveler' => 1]]))
        ->assertSuccessful()
        ->assertSee('Garage Moreau')
        ->assertDontSee('Cabinet Lemoine');
});

it('filtre les clients sans aucun contrat de maintenance', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $clientSansContrat = Client::factory()->create(['raison_sociale' => 'Étude Notariale Voisin']);

    $clientAvecContrat = Client::factory()->create(['raison_sociale' => 'Garage Moreau']);
    ContratMaintenance::factory()->for($clientAvecContrat)->create();

    $this->get(route('admin.clients.list', ['s' => ['sans_contrat' => 1]]))
        ->assertSuccessful()
        ->assertSee('Étude Notariale Voisin')
        ->assertDontSee('Garage Moreau');
});
