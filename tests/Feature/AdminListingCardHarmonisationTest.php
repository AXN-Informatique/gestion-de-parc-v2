<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Liste;
use App\Models\Logiciel;
use App\Models\ModelePoste;
use App\Models\Poste;
use App\Models\Processeur;
use Axn\AuthenticationLogs\Models\AuthenticationLog;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Harmonisation « carte + pied » des listes transverses (admin)
|--------------------------------------------------------------------------
|
| Référentiel parc, recherche de postes, journal des connexions, accès
| utilisateurs et rôles : chaque écran doit rendre la carte `.listing-card`.
| Les listes paginées portent en plus le pied « Affichage de X à Y sur Z ».
|
*/

$referentiel = [
    'listes' => [
        'admin.parameters.referentiel.listes',
        fn (bool $archive) => tap(Liste::factory()->create(['libelle' => 'Libellé témoin']), fn (Liste $m) => $archive && $m->delete()),
        'Libellé témoin',
    ],
    'logiciels' => [
        'admin.parameters.referentiel.logiciels',
        fn (bool $archive) => tap(Logiciel::factory()->create(['nom' => 'Logiciel témoin']), fn (Logiciel $m) => $archive && $m->delete()),
        'Logiciel témoin',
    ],
    'modèles de postes' => [
        'admin.parameters.referentiel.modeles-postes',
        fn (bool $archive) => tap(ModelePoste::factory()->create(['modele' => 'Modèle témoin']), fn (ModelePoste $m) => $archive && $m->delete()),
        'Modèle témoin',
    ],
    'processeurs' => [
        'admin.parameters.referentiel.processeurs',
        fn (bool $archive) => tap(Processeur::factory()->create(['nom' => 'Processeur témoin']), fn (Processeur $m) => $archive && $m->delete()),
        'Processeur témoin',
    ],
];

it('affiche la liste du référentiel dans la carte commune avec son pied', function (string $prefixe, Closure $creer, string $libelle): void {
    actingAsUserWith(['access admin', 'manage parameters']);
    $creer(false);

    $this->get(route($prefixe.'.list'))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="'.$libelle.'"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
})->with($referentiel);

it('affiche les archives du référentiel dans la carte commune avec son pied', function (string $prefixe, Closure $creer, string $libelle): void {
    actingAsUserWith(['access admin', 'manage parameters']);
    $creer(true);

    $this->get(route($prefixe.'.archives'))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="'.$libelle.'"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
})->with($referentiel);

it('affiche la recherche de postes dans la carte commune avec son pied', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create(['raison_sociale' => 'Client témoin']);
    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-TEMOIN']);

    $this->get(route('admin.clients.recherche-postes'))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="PC-TEMOIN"', false)
        ->assertSee('title="Client témoin"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
});

it('affiche le journal des connexions dans la carte commune avec son pied', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create(['raison_sociale' => 'Client journal']);
    AuthenticationLog::create([
        'authenticatable_type' => $client->getMorphClass(),
        'authenticatable_id' => $client->id,
        'ip_address' => '203.0.113.7',
        'login_at' => now(),
        'login_successful' => true,
    ]);

    $this->get(route('admin.clients.journal-connexions.list'))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="Client journal"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
});

it('affiche la liste des utilisateurs et ses archives dans la carte commune', function (): void {
    actingAsUserWith(['access admin'], ['is_super_admin' => true]);
    // La popover des rôles du package attend ses propres permissions : sans lien, elle n'en lit aucune.
    DB::table('role_has_permissions')->delete();

    $this->get(route('admin.access.users.list'))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('Affichage de 1 à');

    $this->get(route('admin.access.users.archives'))->assertSuccessful();
});

it('affiche la liste des rôles dans la carte commune', function (): void {
    actingAsUserWith(['access admin'], ['is_super_admin' => true]);
    DB::table('role_has_permissions')->delete();

    $this->get(route('admin.access.roles.list'))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false);
});
