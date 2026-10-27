<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Imprimante;

/*
|--------------------------------------------------------------------------
| Liste des imprimantes d'un client (admin)
|--------------------------------------------------------------------------
|
| Même portée que la liste clients depuis le remplacement de l'indicateur
| `actif` par l'archivage (soft delete) : la liste principale ne montre plus
| que les imprimantes actives, les archivées ayant leur propre écran. Affichage
| explicite des champs absents (« — non renseigné ») au lieu d'une case vide
| ambiguë (site et chemin réseau vides sur la majorité des imprimantes réelles
| constatées lors de la conception de l'écran).
|
*/

it('affiche les imprimantes actives et masque les archivées', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Imprimante::factory()->for($client)->create(['nom' => 'Imprimante active']);
    Imprimante::factory()->for($client)->trashed()->create(['nom' => 'Imprimante archivée']);

    $this->get(route('admin.clients.imprimantes.list', $client))
        ->assertSuccessful()
        ->assertSee('Imprimante active')
        ->assertDontSee('Imprimante archivée');
});

it('affiche « non renseigné » pour un site ou un chemin réseau absent', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Imprimante::factory()->for($client)->create([
        'nom' => 'Imprimante sans site',
        'site_id' => null,
        'chemin_reseau' => null,
        'numero_serie' => null,
    ]);

    $this->get(route('admin.clients.imprimantes.list', $client))
        ->assertSuccessful()
        ->assertSeeInOrder(['Imprimante sans site', '— non renseigné', '— non renseigné', '— non renseigné']);
});

it('affiche le pied commun sur la liste et sur les archives des imprimantes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Imprimante::factory()->for($client)->create(['nom' => 'Imprimante témoin']);
    Imprimante::factory()->for($client)->trashed()->create(['nom' => 'Imprimante archivée témoin']);

    $this->get(route('admin.clients.imprimantes.list', $client))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="Imprimante témoin"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');

    $this->get(route('admin.clients.imprimantes.archives', $client))
        ->assertSuccessful()
        ->assertSee('title="Imprimante archivée témoin"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
});
