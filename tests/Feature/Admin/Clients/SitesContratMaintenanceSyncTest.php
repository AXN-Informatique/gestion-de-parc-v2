<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Site;

/**
 * Rattrapage du constat transverse n°3 (`03-verification-fonctionnalites.md`) :
 * un site créé ou modifié doit être rattaché à tous les contrats de maintenance
 * du client (legacy `clt_site_pop.php`), sans jamais écraser une durée de
 * déplacement déjà saisie sur un rattachement existant.
 */
it('rattache un site nouvellement créé à tous les contrats de maintenance existants du client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat1 = ContratMaintenance::factory()->for($client)->create();
    $contrat2 = ContratMaintenance::factory()->for($client)->create();

    $response = $this->post(route('admin.clients.sites.store', $client), [
        'nom' => 'Site principal',
    ]);

    $response->assertRedirect();

    $site = Site::where('client_id', $client->id)->firstOrFail();

    expect($site->contratsMaintenance()->pluck('contrats_maintenance.id')->all())
        ->toEqualCanonicalizing([$contrat1->id, $contrat2->id]);

    expect($site->contratsMaintenance()->first()->pivot->duree_deplacement_minutes)->toBe(0);
});

it('rattache un site existant à un contrat de maintenance créé après lui, sans toucher aux rattachements déjà en place', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $site = Site::factory()->for($client)->create();
    $contratExistant = ContratMaintenance::factory()->for($client)->create();

    // Rattachement déjà saisi manuellement depuis la fiche du contrat, avec une
    // durée de déplacement non nulle : ne doit jamais être écrasé.
    $site->contratsMaintenance()->attach($contratExistant->id, ['duree_deplacement_minutes' => 45]);

    $contratNouveau = ContratMaintenance::factory()->for($client)->create();

    $response = $this->put(route('admin.clients.sites.update', [$client, $site]), [
        'nom' => $site->nom,
    ]);

    $response->assertRedirect();

    $site->refresh();

    expect($site->contratsMaintenance()->pluck('contrats_maintenance.id')->all())
        ->toEqualCanonicalizing([$contratExistant->id, $contratNouveau->id]);

    $pivotExistant = $site->contratsMaintenance()->where('contrats_maintenance.id', $contratExistant->id)->first()->pivot;
    expect($pivotExistant->duree_deplacement_minutes)->toBe(45);

    $pivotNouveau = $site->contratsMaintenance()->where('contrats_maintenance.id', $contratNouveau->id)->first()->pivot;
    expect($pivotNouveau->duree_deplacement_minutes)->toBe(0);
});

it("ne rattache un site à aucun contrat d'un autre client", function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $autreClient = Client::factory()->create();
    ContratMaintenance::factory()->for($autreClient)->create();

    $response = $this->post(route('admin.clients.sites.store', $client), [
        'nom' => 'Site isolé',
    ]);

    $response->assertRedirect();

    $site = Site::where('client_id', $client->id)->firstOrFail();

    expect($site->contratsMaintenance()->count())->toBe(0);
});
