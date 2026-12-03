<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\ElementReseau;
use App\Models\Imprimante;
use App\Models\ObjetCompteRendu;
use App\Models\Poste;
use App\Models\Service;
use App\Models\Site;
use App\Models\Utilisateur;

/*
|--------------------------------------------------------------------------
| Archivage et restauration des fiches d'un client (admin)
|--------------------------------------------------------------------------
|
| Même patron pour tous les domaines : `PATCH …/archiver` (soft delete) et
| `PATCH …/restaurer`, réservés à « manage clients », sous-ressource résolue
| via le client parent (scopeBindings : la fiche d'un autre client répond 404).
| Chaque ligne : préfixe de route, nom du paramètre de route, modèle.
|
*/

dataset('domaines archivables', [
    'services' => ['admin.clients.services', 'service', Service::class],
    'sites' => ['admin.clients.sites', 'site', Site::class],
    'utilisateurs' => ['admin.clients.utilisateurs', 'utilisateur', Utilisateur::class],
    'postes' => ['admin.clients.postes', 'poste', Poste::class],
    'imprimantes' => ['admin.clients.imprimantes', 'imprimante', Imprimante::class],
    'logiciels' => ['admin.clients.logiciels', 'logiciel', ClientLogiciel::class],
    'éléments réseau' => ['admin.clients.elements-reseau', 'element_reseau', ElementReseau::class],
    'objets du compte rendu' => ['admin.clients.objets-compte-rendu', 'objet_compte_rendu', ObjetCompteRendu::class],
]);

it('archive puis restaure une fiche du client', function (string $route, string $parametre, string $modele): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $fiche = $modele::factory()->for($client)->create();

    $this->from(route('admin.clients.edit', $client))
        ->patch(route("{$route}.archive", ['client' => $client, $parametre => $fiche]))
        ->assertRedirect(route('admin.clients.edit', $client));
    expect($fiche->fresh()->trashed())->toBeTrue();

    $this->from(route('admin.clients.edit', $client))
        ->patch(route("{$route}.restore", ['client' => $client, $parametre => $fiche]))
        ->assertRedirect(route('admin.clients.edit', $client));
    expect($fiche->fresh()->trashed())->toBeFalse();
})->with('domaines archivables');

it('refuse l’archivage sans « manage clients »', function (string $route, string $parametre, string $modele): void {
    actingAsUserWith(['access admin']);
    $client = Client::factory()->create();
    $fiche = $modele::factory()->for($client)->create();

    $this->patch(route("{$route}.archive", ['client' => $client, $parametre => $fiche]))->assertForbidden();
    expect($fiche->fresh()->trashed())->toBeFalse();
})->with('domaines archivables');

it('répond 404 sur la fiche d’un autre client, archivage comme restauration', function (string $route, string $parametre, string $modele): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $fiche = $modele::factory()->for(Client::factory())->create();
    $archivee = $modele::factory()->for(Client::factory())->trashed()->create();

    $this->patch(route("{$route}.archive", ['client' => $client, $parametre => $fiche]))->assertNotFound();
    $this->patch(route("{$route}.restore", ['client' => $client, $parametre => $archivee]))->assertNotFound();

    expect($fiche->fresh()->trashed())->toBeFalse()
        ->and($archivee->fresh()->trashed())->toBeTrue();
})->with('domaines archivables');

it('archive puis restaure un client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();

    $this->from(route('admin.clients.list'))->patch(route('admin.clients.archive', $client))->assertRedirect();
    expect($client->fresh()->trashed())->toBeTrue();

    $this->from(route('admin.clients.archives'))->patch(route('admin.clients.restore', $client))->assertRedirect();
    expect($client->fresh()->trashed())->toBeFalse();
});

it('refuse l’archivage d’un client sans « manage clients »', function (): void {
    actingAsUserWith(['access admin']);
    $client = Client::factory()->create();

    $this->patch(route('admin.clients.archive', $client))->assertForbidden();
    expect($client->fresh()->trashed())->toBeFalse();
});
