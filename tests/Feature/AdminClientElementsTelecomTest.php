<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ElementTelecom;

beforeEach(function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
});

it('crée plusieurs éléments télécom en une fois', function (): void {
    $client = Client::factory()->create();

    $this->post(route('admin.clients.elements-telecom.store', $client), ['libelles' => ['Fibre', ' Ligne 1 ', '']])
        ->assertSessionDoesntHaveErrors();

    expect($client->elementsTelecom()->pluck('libelle')->all())->toEqualCanonicalizing(['Fibre', 'Ligne 1']);
});

it('refuse une désignation déjà utilisée par le même client', function (): void {
    $client = Client::factory()->create();
    ElementTelecom::factory()->for($client)->create(['libelle' => 'Fibre']);

    $this->post(route('admin.clients.elements-telecom.store', $client), ['libelles' => ['fibre', 'Autre']])
        ->assertSessionHasErrors('libelles.0');

    expect($client->elementsTelecom()->count())->toBe(1);
});

it('refuse deux désignations identiques dans la même saisie', function (): void {
    $client = Client::factory()->create();

    $this->post(route('admin.clients.elements-telecom.store', $client), ['libelles' => ['Fibre', 'FIBRE']])
        ->assertSessionHasErrors();

    expect($client->elementsTelecom()->count())->toBe(0);
});

it('accepte la même désignation chez un autre client', function (): void {
    ElementTelecom::factory()->create(['libelle' => 'Fibre']);
    $client = Client::factory()->create();

    $this->post(route('admin.clients.elements-telecom.store', $client), ['libelles' => ['Fibre']])
        ->assertSessionDoesntHaveErrors();

    expect($client->elementsTelecom()->count())->toBe(1);
});

it('supprime définitivement un élément télécom', function (): void {
    $client = Client::factory()->create();
    $element = ElementTelecom::factory()->for($client)->create();

    $this->delete(route('admin.clients.elements-telecom.destroy', [$client, $element]))->assertRedirect();

    $this->assertDatabaseMissing('elements_telecom', ['id' => $element->id]);
});
