<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Poste;

/*
|--------------------------------------------------------------------------
| Fiche client (admin) — vue d'ensemble
|--------------------------------------------------------------------------
|
| La refonte remplace 12 cartes identiques par une liste triée par volume
| (les domaines renseignés en tête) et replie les domaines sans donnée.
|
*/

it('trie les domaines renseignés du plus au moins fourni', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Poste::factory()->for($client)->count(2)->create();
    DemandeIntervention::factory()->for($client)->count(5)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSeeInOrder(['Demandes d’intervention', 'Postes']);
});

it('signale les demandes d’intervention sans état comme une alerte', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    // etat_id est laissé à null par la factory : « sans état » par défaut.
    DemandeIntervention::factory()->for($client)->count(3)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('3 sans état')
        ->assertSee('text-bg-warning', false);
});

it('replie les domaines sans donnée pour ce client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Poste::factory()->for($client)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Afficher aussi les domaines sans données pour ce client (11)');
});

it('regroupe les domaines sous « support & contrats » avant « parc informatique »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Poste::factory()->for($client)->create();
    DemandeIntervention::factory()->for($client)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSeeInOrder(['Support & contrats', 'Demandes d’intervention', 'Parc informatique', 'Postes']);
});

it('propose la création d’une demande d’intervention depuis la fiche client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee(route('admin.clients.demandes-interventions.create', $client), false);
});

it('affiche le statut et les coordonnées du client dans le bandeau d’identité', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create([
        'raison_sociale' => 'Sarl Dupont Informatique',
        'ville' => 'Tours',
        'telephone' => '0247000000',
    ]);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Client actif')
        ->assertSee('Tours')
        ->assertSee('0247000000')
        ->assertSee('Client depuis '.$client->date_creation->format('Y'));
});

it('liste les derniers événements du client dans l’historique récent', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Panne imprimante étage 2']);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Historique récent')
        ->assertSee('Panne imprimante étage 2');
});
