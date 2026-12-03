<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ElementReseau;
use App\Models\Imprimante;
use App\Models\ObjetCompteRendu;
use App\Models\Service;
use App\Models\Site;
use App\Models\Utilisateur;

/*
|--------------------------------------------------------------------------
| Ajout et modification des fiches simples d'un client (admin)
|--------------------------------------------------------------------------
|
| Chaque ligne : préfixe de route, paramètre de route, modèle, champ témoin.
| Le champ témoin suffit à valider le formulaire (les autres sont facultatifs).
|
*/

dataset('domaines simples', [
    'services' => ['admin.clients.services', 'service', Service::class, 'nom'],
    'utilisateurs' => ['admin.clients.utilisateurs', 'utilisateur', Utilisateur::class, 'nom'],
    'imprimantes' => ['admin.clients.imprimantes', 'imprimante', Imprimante::class, 'nom'],
    'éléments réseau' => ['admin.clients.elements-reseau', 'element_reseau', ElementReseau::class, 'libelle'],
    'objets du compte rendu' => ['admin.clients.objets-compte-rendu', 'objet_compte_rendu', ObjetCompteRendu::class, 'libelle'],
]);

it('ajoute une fiche rattachée au client', function (string $route, string $parametre, string $modele, string $champ): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();

    $this->from(route("{$route}.list", $client))
        ->post(route("{$route}.store", $client), [$champ => 'Fiche ajoutée'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($modele::query()->where('client_id', $client->id)->where($champ, 'Fiche ajoutée')->exists())->toBeTrue();
})->with('domaines simples');

it('modifie une fiche du client', function (string $route, string $parametre, string $modele, string $champ): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $fiche = $modele::factory()->for($client)->create();

    $this->from(route("{$route}.list", $client))
        ->put(route("{$route}.update", ['client' => $client, $parametre => $fiche]), [$champ => 'Fiche modifiée'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($fiche->fresh()->{$champ})->toBe('Fiche modifiée');
})->with('domaines simples');

it('refuse l’ajout sans « manage clients »', function (string $route, string $parametre, string $modele, string $champ): void {
    actingAsUserWith(['access admin']);
    $client = Client::factory()->create();

    $this->post(route("{$route}.store", $client), [$champ => 'Fiche ajoutée'])->assertForbidden();

    expect($modele::query()->where($champ, 'Fiche ajoutée')->exists())->toBeFalse();
})->with('domaines simples');

it('refuse la modification de la fiche d’un autre client', function (string $route, string $parametre, string $modele, string $champ): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $fiche = $modele::factory()->for(Client::factory())->create();
    $avant = $fiche->{$champ};

    $this->put(route("{$route}.update", ['client' => $client, $parametre => $fiche]), [$champ => 'Fiche modifiée'])
        ->assertNotFound();

    expect($fiche->fresh()->{$champ})->toBe($avant);
})->with('domaines simples');

it('refuse de rattacher une imprimante au site d’un autre client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $siteAutreClient = Site::factory()->for(Client::factory())->create();

    $this->post(route('admin.clients.imprimantes.store', $client), ['nom' => 'HP', 'site_id' => $siteAutreClient->id])
        ->assertSessionHasErrors('site_id');
});
