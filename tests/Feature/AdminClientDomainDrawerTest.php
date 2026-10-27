<?php

declare(strict_types=1);

use App\Livewire\ClientDomainDrawer;
use App\Models\Client;
use App\Models\Poste;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Tiroir de prévisualisation (fiche client)
|--------------------------------------------------------------------------
|
| Aperçu sans quitter la fiche client, pour les domaines qui le prennent en
| charge (postes, imprimantes pour l'instant). La recherche avancée / tri /
| export restent sur la page complète, non couverts ici.
|
*/

it('n’affiche rien tant qu’aucun domaine n’est ouvert', function (): void {
    $client = Client::factory()->create();

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->assertDontSee('Postes')
        ->assertDontSee('Imprimantes');
});

it('affiche un aperçu des postes actifs du client à l’ouverture', function (): void {
    $client = Client::factory()->create();
    Poste::factory()->for($client)->create(['nom' => 'PC-COMPTA-01']);
    Poste::factory()->for($client)->create(['nom' => 'PC-STOCK-02']);
    // Comme la liste complète, l'aperçu ignore les postes archivés.
    Poste::factory()->for($client)->trashed()->create(['nom' => 'PC-ARCHIVE-03']);

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->call('ouvrir', 'postes')
        ->assertSee('Postes')
        ->assertSee('PC-COMPTA-01')
        ->assertSee('PC-STOCK-02')
        ->assertDontSee('PC-ARCHIVE-03');
});

it('titre le tiroir au niveau 2 de la hiérarchie, sans sauter de niveau', function (): void {
    $client = Client::factory()->create();
    Poste::factory()->for($client)->create(['nom' => 'PC-COMPTA-01']);

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->call('ouvrir', 'postes')
        ->assertSeeHtml('<h2 class="offcanvas-title h5" id="client-domain-drawer-label">')
        ->assertDontSeeHtml('<h5 class="offcanvas-title"');
});

it('filtre l’aperçu par la recherche', function (): void {
    $client = Client::factory()->create();
    Poste::factory()->for($client)->create(['nom' => 'PC-COMPTA-01']);
    Poste::factory()->for($client)->create(['nom' => 'PC-STOCK-02']);

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->call('ouvrir', 'postes')
        ->set('recherche', 'COMPTA')
        ->assertSee('PC-COMPTA-01')
        ->assertDontSee('PC-STOCK-02');
});

it('ne montre que les postes d’un autre client', function (): void {
    $client = Client::factory()->create();
    $autreClient = Client::factory()->create();
    Poste::factory()->for($client)->create(['nom' => 'PC-CLIENT-A']);
    Poste::factory()->for($autreClient)->create(['nom' => 'PC-CLIENT-B']);

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->call('ouvrir', 'postes')
        ->assertSee('PC-CLIENT-A')
        ->assertDontSee('PC-CLIENT-B');
});

it('se ferme et n’affiche plus rien', function (): void {
    $client = Client::factory()->create();
    Poste::factory()->for($client)->create(['nom' => 'PC-COMPTA-01']);

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->call('ouvrir', 'postes')
        ->assertSee('PC-COMPTA-01')
        ->call('fermer')
        ->assertDontSee('PC-COMPTA-01');
});

it('ignore un domaine inconnu sans planter', function (): void {
    $client = Client::factory()->create();

    Livewire::test(ClientDomainDrawer::class, ['client' => $client])
        ->call('ouvrir', 'domaine-qui-n-existe-pas')
        ->assertOk();
});

it('est ouvert depuis les lignes Parc de la fiche avec les clés de domaine attendues', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Poste::factory()->for($client)->create();

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('data-bs-target="#client-domain-drawer"', false)
        ->assertSee("Livewire.dispatch('ouvrir-domaine-client', { domaine: 'postes' })", false)
        ->assertSee("Livewire.dispatch('ouvrir-domaine-client', { domaine: 'imprimantes' })", false);
});
