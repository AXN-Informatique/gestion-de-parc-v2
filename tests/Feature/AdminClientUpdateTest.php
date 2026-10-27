<?php

declare(strict_types=1);

use App\Models\Client;

/*
|--------------------------------------------------------------------------
| Modification d'une fiche client (admin)
|--------------------------------------------------------------------------
|
| L'indicateur « actif » est désormais entièrement dérivé de `deleted_at`
| (App\Models\Concerns\Archivable) : seules les routes archiver/restaurer le
| font varier. Le formulaire ne doit donc plus exposer de case à cocher
| « Actif » qui laisserait croire qu'elle a un effet à l'enregistrement — elle
| a existé un temps sans jamais être prise en compte par ClientRequest ni par
| Client::$fillable.
|
*/

it('ne fait pas varier le statut actif du client à l’enregistrement', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => 'Sarl Dupont Informatique']);

    $this->put(route('admin.clients.update', $client), [
        'raison_sociale' => 'Sarl Dupont Informatique',
        'identifiant_connexion' => $client->identifiant_connexion,
        'actif' => '0',
    ])->assertRedirect(route('admin.clients.edit', $client));

    expect($client->refresh()->actif)->toBeTrue();
});

it('n’affiche plus de case à cocher « Actif » sur le formulaire', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertDontSee('name="actif"', false);
});
