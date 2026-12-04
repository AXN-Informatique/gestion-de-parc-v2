<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;

it('affiche un lien unique Exports dans le menu', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.exports.index'), false)
        ->assertDontSee('collapse-exports', false);
});

it('masque le lien Exports sans la permission manage clients', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee(route('admin.exports.index'), false);
});

it('affiche les six exports avec leurs colonnes réelles', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.exports.index'))
        ->assertOk()
        ->assertSee('Liste des contrats de maintenance')
        ->assertSee('Situation des contrats de maintenance')
        ->assertSee('Temps d’intervention')
        ->assertSee('Heures d’un client')
        ->assertSee('Parc de postes')
        ->assertSee('Journal de connexions à l’extranet')
        ->assertSee('Ancienneté en jours')
        ->assertSee(route('admin.clients.export-temps-interventions'), false);
});

it('présélectionne le client demandé', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();

    $this->get(route('admin.exports.index', ['client' => $client->id]))
        ->assertOk()
        ->assertSee('value="'.$client->id.'" selected', false);
});

it('liste les contrats d’un client en JSON', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $contrat = ContratMaintenance::factory()->create();

    $this->getJson(route('admin.exports.contrats-client', $contrat->client_id))
        ->assertOk()
        ->assertJsonPath('0.id', $contrat->id);
});

it('refuse l’écran des exports sans la permission', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.exports.index'))->assertForbidden();
});
