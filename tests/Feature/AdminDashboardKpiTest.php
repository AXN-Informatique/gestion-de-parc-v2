<?php

declare(strict_types=1);

use App\Enums\FamilleListe;
use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\ContratMaintenance;
use App\Models\DemandeIntervention;
use App\Models\Liste;
use App\Models\Poste;
use Illuminate\Support\Str;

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
        ->toContain('Demandes sans état')
        ->toContain('Contrats à renouveler')
        ->toContain('Licences en dépassement')
        ->toContain('Postes en fin de garantie')
        ->toContain('Demandes d’intervention par mois')
        ->toContain('Répartition par état');
});

it('masque les indicateurs et les graphiques à un utilisateur sans « manage clients »', function (): void {
    actingAsUserWith(['access admin']);

    $content = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();

    expect($content)
        ->not->toContain('Demandes sans état')
        ->not->toContain('Demandes d’intervention par mois')
        ->not->toContain('Répartition par état')
        ->not->toContain('Nécessite votre attention');
});

it('n’affiche aucune donnée de démonstration ni badge « Démo »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $content = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();

    expect($content)
        ->not->toContain('Démo')
        ->not->toContain('badge-demo');
});

it('affiche le nombre de demandes créées sur 7 jours, sans les plus anciennes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create(['created_at' => now()->subDays(2)]);
    DemandeIntervention::factory()->for($client)->create(['created_at' => now()->subDays(8)]);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('1 créée(s) sur 7 j., tous états', false);
});

it('affiche la répartition par état et le total dans la carte dédiée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $nonTraitee = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Non traitée']);
    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->count(2)->create(['etat_id' => $nonTraitee->id]);
    DemandeIntervention::factory()->for($client)->create(['etat_id' => null]);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('3 demande(s)', false)
        ->assertSee('Non traitée')
        ->assertSee('Sans état');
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

it('ne remonte pas dans le bloc « nécessite votre attention » les demandes terminées ou annulées', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $termine = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Terminé']);
    $annule = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Annulé interne']);
    $planifiee = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Planifiée']);
    $client = Client::factory()->create();
    $ancienne = now()->subDays(5);

    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande close terminee', 'etat_id' => $termine->id, 'created_at' => $ancienne]);
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande close annulee', 'etat_id' => $annule->id, 'created_at' => $ancienne]);
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande ouverte ancienne', 'etat_id' => $planifiee->id, 'created_at' => $ancienne]);
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande ouverte recente', 'etat_id' => $planifiee->id, 'created_at' => now()->subHours(2)]);
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande sans etat', 'etat_id' => null, 'created_at' => now()->subHours(2)]);

    $contenu = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();
    $bloc = Str::between($contenu, 'Nécessite votre attention', 'Échéances contrats');

    expect($bloc)
        ->toContain('Demande ouverte ancienne')
        ->toContain('Demande sans etat')
        ->not->toContain('Demande close terminee')
        ->not->toContain('Demande close annulee')
        ->not->toContain('Demande ouverte recente');
});

it('compte toujours les demandes sans état, closes ou non, dans le KPI', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $termine = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Terminé']);
    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->count(2)->create(['etat_id' => null]);
    DemandeIntervention::factory()->for($client)->create(['etat_id' => $termine->id, 'created_at' => now()->subDays(5)]);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('>2<', false);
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
