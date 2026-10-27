<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\ContratMaintenance;
use App\Models\DemandeIntervention;
use App\Models\Poste;

/*
|--------------------------------------------------------------------------
| Tableau de bord — indicateurs tous clients confondus
|--------------------------------------------------------------------------
|
| Ajoutés suite au constat, en concevant l'écran Logiciels, qu'une licence en
| dépassement n'était signalée nulle part : ces indicateurs comptent sur
| l'ensemble des clients, pas un seul, donc réservés à qui peut voir tous
| les clients (permission « manage clients »).
|
*/

it('affiche les indicateurs à un utilisateur autorisé à gérer les clients', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create();

    $content = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();

    expect($content)
        ->toContain('intervention sans état')
        ->toContain('contrat(s) de maintenance expirant sous 30 jours')
        ->toContain('licence(s) logicielle(s) en dépassement')
        ->toContain('en fin de garantie sous 30 jours');
});

it('masque les indicateurs à un utilisateur sans « manage clients »', function (): void {
    actingAsUserWith(['access admin']);

    $content = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();

    expect($content)->not->toContain('intervention sans état');
});

it('compte les demandes sans état tous clients confondus', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $clientA = Client::factory()->create();
    $clientB = Client::factory()->create();
    DemandeIntervention::factory()->for($clientA)->count(2)->create();
    DemandeIntervention::factory()->for($clientB)->create();

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('>3<', false);
});

it('compte les contrats expirant sous 30 jours, pas au-delà', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    ContratMaintenance::factory()->for($client)->create(['date_fin' => now()->addDays(10)]);
    ContratMaintenance::factory()->for($client)->create(['date_fin' => now()->addDays(90)]);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('>1<', false);
});

it('compte les licences en dépassement tous clients confondus', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $licence = ClientLogiciel::factory()->for($client)->create(['nombre_licences' => 1]);
    $licence->postes()->attach(Poste::factory()->for($client)->count(2)->create());

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('>1<', false);
});

it('compte les postes actifs dont la garantie expire sous 30 jours, pas les autres', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    // Expire dans 10 jours : compté.
    Poste::factory()->for($client)->create([
        'date_achat' => now()->addDays(10)->subMonths(12)->toDateString(),
        'duree_garantie_mois' => 12,
    ]);
    // Déjà expirée depuis longtemps : pas une alerte actionnable, pas compté.
    Poste::factory()->for($client)->create([
        'date_achat' => now()->subYears(5)->toDateString(),
        'duree_garantie_mois' => 12,
    ]);
    // Encore largement sous garantie : pas compté.
    Poste::factory()->for($client)->create([
        'date_achat' => now()->toDateString(),
        'duree_garantie_mois' => 36,
    ]);
    // Archivé : pas compté même si l'échéance correspond.
    Poste::factory()->for($client)->trashed()->create([
        'date_achat' => now()->addDays(10)->subMonths(12)->toDateString(),
        'duree_garantie_mois' => 12,
    ]);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('>1<', false);
});

it('signale les demandes d’intervention sans état dans le bloc « nécessite votre attention »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => 'Sarl Dupont Informatique']);
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Serveur de fichiers inaccessible']);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('Nécessite votre attention')
        ->assertSee('Serveur de fichiers inaccessible')
        ->assertSee('Sarl Dupont Informatique');
});

it('liste les demandes créées récemment dans le bloc activité récente', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Installation poste caisse n°2']);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('Activité récente')
        ->assertSee('Installation poste caisse n°2');
});

it('liste les contrats arrivant à échéance sous 30 jours', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    ContratMaintenance::factory()->for($client)->create([
        'numero_contrat' => 'CM-2026-042',
        'intitule' => null,
        'date_fin' => now()->addDays(10),
    ]);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('Échéances contrats')
        ->assertSee('CM-2026-042');
});

it('rend le KPI des postes en fin de garantie cliquable vers la recherche postes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee(route('admin.clients.recherche-postes'), false);
});

it('rend les KPI demandes sans état et contrats à renouveler cliquables vers le bloc « nécessite votre attention »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create();
    ContratMaintenance::factory()->for($client)->create(['date_fin' => now()->addDays(10)]);

    $content = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();

    expect($content)
        ->toContain('id="attention"')
        ->toContain('href="#attention" class="stretched-link" aria-label="Voir les demandes sans état"')
        ->toContain('href="#attention" class="stretched-link" aria-label="Voir les contrats à renouveler"');
});
