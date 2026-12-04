<?php

declare(strict_types=1);

use App\Models\Client;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Mots de passe extranet des clients
|--------------------------------------------------------------------------
|
| Chiffrés de façon réversible (cast `encrypted`, comme le legacy et
| AccessManager dans Savane) pour que le support puisse les relire, sous la
| permission `view client passwords`. La connexion extranet compare la valeur
| déchiffrée.
|
*/

it('stocke les mots de passe chiffrés de façon réversible, jamais en clair ni en bcrypt', function (): void {
    $client = Client::factory()->complexe()->create([
        'mot_de_passe' => 'Utilisateur-42',
        'mot_de_passe_administrateur' => 'Administrateur-42',
    ]);

    $ligne = DB::table('clients')->find($client->id);

    expect($ligne->mot_de_passe)->not->toBe('Utilisateur-42')
        ->not->toStartWith('$2y$')
        ->and(Crypt::decryptString($ligne->mot_de_passe))->toBe('Utilisateur-42')
        ->and(Crypt::decryptString($ligne->mot_de_passe_administrateur))->toBe('Administrateur-42');
});

it('connecte le compte utilisateur et le compte administrateur avec leur mot de passe', function (string $compte, bool $estAdministrateur): void {
    $client = Client::factory()->complexe()->create([
        'identifiant_connexion' => 'clt-amycel',
        'mot_de_passe' => 'Utilisateur-42',
        'identifiant_connexion_administrateur' => 'adm-amycel',
        'mot_de_passe_administrateur' => 'Administrateur-42',
    ]);

    [$login, $password] = $compte === 'utilisateur'
        ? ['clt-amycel', 'Utilisateur-42']
        : ['adm-amycel', 'Administrateur-42'];

    $this->post(route('espace-client.login.store'), ['login' => $login, 'password' => $password])
        ->assertRedirect(route('espace-client.dashboard'));

    $this->assertAuthenticatedAs($client, 'client');
    expect(session('espace_client.est_administrateur'))->toBe($estAdministrateur);
})->with([
    'utilisateur' => ['utilisateur', false],
    'administrateur' => ['administrateur', true],
]);

it('refuse un mauvais mot de passe ou le mot de passe de l’autre compte', function (string $password): void {
    Client::factory()->complexe()->create([
        'identifiant_connexion' => 'clt-amycel',
        'mot_de_passe' => 'Utilisateur-42',
        'mot_de_passe_administrateur' => 'Administrateur-42',
    ]);

    $this->post(route('espace-client.login.store'), ['login' => 'clt-amycel', 'password' => $password])
        ->assertSessionHasErrors('login');

    $this->assertGuest('client');
})->with(['mauvais' => 'Faux-mot-de-passe', 'autre compte' => 'Administrateur-42']);

it('affiche les mots de passe en clair sur la fiche avec la permission dédiée', function (): void {
    actingAsUserWith(['access admin', 'manage clients', 'view client passwords']);

    $client = Client::factory()->complexe()->create([
        'mot_de_passe' => 'Utilisateur-42',
        'mot_de_passe_administrateur' => 'Administrateur-42',
    ]);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('Utilisateur-42')
        ->assertSee('Administrateur-42')
        ->assertSee('data-secret-toggle="#fiche-mot-de-passe"', false);
});

it('ne fait jamais apparaître les mots de passe dans le HTML sans la permission', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->complexe()->create([
        'mot_de_passe' => 'Utilisateur-42',
        'mot_de_passe_administrateur' => 'Administrateur-42',
    ]);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertDontSee('Utilisateur-42')
        ->assertDontSee('Administrateur-42')
        ->assertSee('Défini, masqué');
});

it('conserve le mot de passe actuel quand le champ est laissé vide', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['mot_de_passe' => 'Utilisateur-42']);

    $this->put(route('admin.clients.update', $client), [
        'raison_sociale' => $client->raison_sociale,
        'identifiant_connexion' => $client->identifiant_connexion,
        'mot_de_passe' => '',
    ])->assertRedirect(route('admin.clients.edit', $client));

    expect($client->refresh()->mot_de_passe)->toBe('Utilisateur-42');
});
