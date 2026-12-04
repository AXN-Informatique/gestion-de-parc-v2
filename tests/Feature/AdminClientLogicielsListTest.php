<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\Logiciel;
use App\Models\Poste;

/*
|--------------------------------------------------------------------------
| Liste des logiciels d'un client (admin) — conformité des licences
|--------------------------------------------------------------------------
|
| Trouvé sur données réelles en concevant l'écran : des licences payées mais
| jamais installées, et au moins un cas de dépassement (plus de postes
| équipés que de licences achetées) — jamais détecté ni signalé auparavant.
|
*/

it('calcule la synthèse de conformité sur l’ensemble des licences du client, pas seulement la page affichée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    // Conforme : 1 licence, 1 poste équipé.
    $conforme = ClientLogiciel::factory()->for($client)->create(['nombre_licences' => 1]);
    $conforme->postes()->attach(Poste::factory()->for($client)->create());

    // Dépassement : 1 licence, 2 postes équipés.
    $depassement = ClientLogiciel::factory()->for($client)->create(['nombre_licences' => 1]);
    $depassement->postes()->attach(Poste::factory()->for($client)->count(2)->create());

    // Jamais installée : 0 poste équipé.
    ClientLogiciel::factory()->for($client)->create(['nombre_licences' => 1]);

    $content = $this->get(route('admin.clients.logiciels.list', $client))
        ->assertSuccessful()
        ->getContent();

    expect($content)
        ->toContain('>3<') // total
        ->toContain('>1<') // en dépassement
        ->toContain('en dépassement')
        ->toContain('jamais installée(s)')
        ->toContain('conforme(s)');
});

it('filtre sur les anomalies uniquement', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $conforme = ClientLogiciel::factory()->for($client)->create([
        'nombre_licences' => 1,
        'logiciel_id' => Logiciel::factory()->create(['nom' => 'Logiciel conforme']),
    ]);
    $conforme->postes()->attach(Poste::factory()->for($client)->create());

    ClientLogiciel::factory()->for($client)->create([
        'nombre_licences' => 1,
        'logiciel_id' => Logiciel::factory()->create(['nom' => 'Logiciel jamais installé']),
    ]);

    $this->get(route('admin.clients.logiciels.list', ['client' => $client, 's' => ['conformite' => 'anomalies']]))
        ->assertSuccessful()
        ->assertSee('title="Logiciel jamais installé"', false)
        // Le nom reste présent dans les listes déroulantes des modales : on
        // vérifie l'absence de la ligne du tableau.
        ->assertDontSee('title="Logiciel conforme"', false);
});

it('masque la clé de licence sans la permission dédiée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    ClientLogiciel::factory()->for($client)->create(['numero_serie' => 'ABCDE-FGHIJ-KLMNO']);

    $this->get(route('admin.clients.logiciels.list', $client))
        ->assertSuccessful()
        ->assertDontSee('ABCDE-FGHIJ-KLMNO')
        ->assertSee('LMNO');
});

it('affiche la clé de licence en clair avec la permission dédiée', function (): void {
    actingAsUserWith(['access admin', 'manage clients', 'view license keys']);

    $client = Client::factory()->create();
    ClientLogiciel::factory()->for($client)->create(['numero_serie' => 'ABCDE-FGHIJ-KLMNO']);

    $this->get(route('admin.clients.logiciels.list', $client))
        ->assertSuccessful()
        ->assertSee('ABCDE-FGHIJ-KLMNO');
});

it('regroupe les licences d’un même logiciel sous un seul en-tête', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $logiciel = Logiciel::factory()->create(['nom' => 'Suite bureautique']);

    ClientLogiciel::factory()->for($client)->count(2)->create(['logiciel_id' => $logiciel->id]);

    $response = $this->get(route('admin.clients.logiciels.list', $client))->assertSuccessful();

    expect(substr_count($response->getContent(), 'scope="colgroup"'))->toBe(1);
});

it('affiche le pied commun sur la liste et sur les archives des logiciels', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $logiciel = Logiciel::factory()->create(['nom' => 'Logiciel témoin']);

    ClientLogiciel::factory()->for($client)->create(['logiciel_id' => $logiciel->id]);
    ClientLogiciel::factory()->for($client)->trashed()->create(['logiciel_id' => $logiciel->id]);

    $this->get(route('admin.clients.logiciels.list', $client))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="Logiciel témoin"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');

    $this->get(route('admin.clients.logiciels.archives', $client))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
});
