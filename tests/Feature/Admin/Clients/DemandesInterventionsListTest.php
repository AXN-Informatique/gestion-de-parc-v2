<?php

declare(strict_types=1);

use App\Enums\FamilleListe;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Liste;

/*
|--------------------------------------------------------------------------
| Liste des demandes d'intervention d'un client (admin)
|--------------------------------------------------------------------------
|
| Couvre les deux ajouts ergonomiques de la refonte : l'âge de la demande
| (absent jusqu'ici, aucune date de résolution stockée sur ce modèle) et les
| chips de filtre rapide par groupe d'état, en complément du filtre par état
| précis déjà existant.
|
*/

it('affiche l’âge d’une demande depuis sa date de demande', function (): void {
    // Locale fixée à « fr » (celle de l'admin en production, cf. APP_LOCALE) :
    // l'environnement de test retombe sinon sur le fallback anglais de Carbon
    // et formate en « 3d » plutôt qu'en « 3 j ».
    app()->setLocale('fr');

    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create([
        'titre' => 'Serveur de fichiers inaccessible',
        'date_demande' => now()->subDays(3),
    ]);

    $this->get(route('admin.clients.demandes-interventions.list', $client))
        ->assertSuccessful()
        ->assertSee('3 j');
});

it('filtre les demandes en cours (sans état compris)', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $etatTermine = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Terminé']);

    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande sans état']);
    DemandeIntervention::factory()->for($client)->create([
        'titre' => 'Demande terminée',
        'etat_id' => $etatTermine->id,
    ]);

    $this->get(route('admin.clients.demandes-interventions.list', [$client, 's' => ['groupe' => 'en_cours']]))
        ->assertSuccessful()
        ->assertSee('Demande sans état')
        ->assertDontSee('Demande terminée');
});

it('filtre les demandes terminées', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $etatTermine = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Terminé']);

    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande sans état']);
    DemandeIntervention::factory()->for($client)->create([
        'titre' => 'Demande terminée',
        'etat_id' => $etatTermine->id,
    ]);

    $this->get(route('admin.clients.demandes-interventions.list', [$client, 's' => ['groupe' => 'terminees']]))
        ->assertSuccessful()
        ->assertSee('Demande terminée')
        ->assertDontSee('Demande sans état');
});

it('affiche l’état d’une demande en pastille, sans marqueur de démonstration', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $etat = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'En cours']);
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande pastillée', 'etat_id' => $etat->id]);

    $this->get(route('admin.clients.demandes-interventions.list', $client))
        ->assertSuccessful()
        ->assertSee('<span class="status-dot">En cours</span>', false)
        ->assertDontSee('Démo');
});

it('présente la liste dans une carte de listing comme les autres domaines du client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Demande en carte']);

    $this->get(route('admin.clients.demandes-interventions.list', $client))
        ->assertSuccessful()
        ->assertSee('card listing-card', false)
        ->assertSee('table-responsive', false)
        ->assertSee('Demande en carte')
        ->assertSee('Filtres rapides')
        ->assertSee('Affichage de 1 à 1 sur 1');
});
