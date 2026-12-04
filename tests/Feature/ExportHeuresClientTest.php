<?php

declare(strict_types=1);

use App\Models\Client;

it('télécharge le fichier des heures d’un client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create(['raison_sociale' => 'AMYCOOK']);

    $response = $this->get(route('admin.clients.contrats-maintenance.export-heures.export', $client));

    $response->assertOk();
    $response->assertDownload('heures-interventions-amycook.xlsx');
});

it('refuse un contrat qui n’appartient pas au client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();

    $this->getJson(route('admin.clients.contrats-maintenance.export-heures.export', [
        'client' => $client,
        'contrat_maintenance_id' => '999999',
    ]))->assertUnprocessable();
});

it('affiche les critères des heures client dans l’écran des exports', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.exports.index'))
        ->assertOk()
        ->assertSee('id="ex-hc-client"', false)
        ->assertSee('id="ex-hc-contrat"', false)
        ->assertDontSee('id="ex-panneau"', false);
});
