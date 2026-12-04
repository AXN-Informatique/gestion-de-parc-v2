<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\EtatTache;
use App\Models\Intervention;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Portail client — demandes d'intervention (Lot 1)
|--------------------------------------------------------------------------
|
| Couvre le câblage du portail self-service : routes, layout dédié, vues, et
| les deux règles métier propres au portail — isolation multi-client (la
| demande d'un autre client répond 403) et workflow de validation par
| l'administrateur client, réservé aux clients « complexes ».
|
| Vérifie aussi que `created_by`/`updated_by` restent NULL sur une écriture du
| portail : axn/laravel-eloquent-authorable lit le garde configuré globalement
| (`web`), pas le garde courant.
|
*/

it('affiche la liste des demandes du client connecté', function (): void {
    $client = Client::factory()->create();
    DemandeIntervention::factory()->for($client)->count(3)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.list'))
        ->assertSuccessful()
        ->assertSee('Demandes d’intervention', false);
});

it('affiche le formulaire de création', function (): void {
    $client = Client::factory()->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.create'))
        ->assertSuccessful();
});

it('affiche le formulaire de modification d’une demande du client', function (): void {
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    Intervention::factory()->for($demande, 'demandeIntervention')->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.edit', $demande))
        ->assertSuccessful();
});

it('refuse l’accès à la demande d’un autre client', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($autre)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.edit', $demande))
        ->assertForbidden();
});

it('affiche le tableau de bord avec les demandes en cours', function (): void {
    $client = Client::factory()->create();
    $termine = EtatTache::factory()->create(['libelle' => 'Terminé']);

    DemandeIntervention::factory()->for($client)->create(['etat_id' => null, 'titre' => 'Demande ouverte']);
    DemandeIntervention::factory()->for($client)->create(['etat_id' => $termine->id, 'titre' => 'Demande close']);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.dashboard'))
        ->assertSuccessful()
        ->assertSee('Demande ouverte')
        ->assertDontSee('Demande close');
});

it('crée une demande sans created_by ni updated_by', function (): void {
    $client = Client::factory()->create();

    $this->actingAs($client, 'client')
        ->post(route('espace-client.demandes-interventions.store'), [
            'titre' => 'Écran noir',
            'date_demande' => '2026-09-22',
            'description' => 'Rien ne s’allume.',
        ])
        ->assertRedirect();

    $demande = DemandeIntervention::query()->where('client_id', $client->id)->firstOrFail();

    expect($demande->numero_ticket_client)->toBe(1)
        ->and($demande->created_by)->toBeNull()
        ->and($demande->updated_by)->toBeNull()
        // Client simple : validée d'office.
        ->and($demande->validee_par_administrateur)->toBeTrue();
});

it('interdit valider/refuser à un client non complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->post(route('espace-client.demandes-interventions.valider', $demande))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->post(route('espace-client.demandes-interventions.refuser', $demande))
        ->assertForbidden();
});

it('autorise valider à l’administrateur d’un client complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => true]);
    $demande = DemandeIntervention::factory()->for($client)->create(['validee_par_administrateur' => null]);

    $this->actingAs($client, 'client')
        ->withSession(['espace_client.est_administrateur' => true])
        ->post(route('espace-client.demandes-interventions.valider', $demande))
        ->assertRedirect(route('espace-client.demandes-interventions.edit', $demande));

    expect($demande->fresh()->validee_par_administrateur)->toBeTrue();
});

it('affiche la liste et le détail des comptes-rendus', function (): void {
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande, 'demandeIntervention')->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.list', $demande))
        ->assertSuccessful();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.show', [$demande, $intervention]))
        ->assertSuccessful();
});

it('rend la fiche de la demande en HTML et en PDF', function (): void {
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.fiche', $demande))
        ->assertSuccessful();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.fiche.pdf', $demande))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
});

it('dépose puis télécharge un fichier joint à sa demande', function (): void {
    // Disque simulé : le disque réel est partagé avec l'environnement de
    // développement (même racine `storage/app`), un test ne doit rien y écrire.
    Storage::fake('demandes-interventions-fichiers');

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->post(route('espace-client.demandes-interventions.fichiers.store', $demande), [
            'titre' => 'Capture de l’erreur',
            'fichier' => UploadedFile::fake()->create('erreur.pdf', 12, 'application/pdf'),
        ])
        ->assertRedirect(route('espace-client.demandes-interventions.edit', $demande));

    $media = $demande->fresh()->fichiersJoints()->first();

    expect($media)->not->toBeNull()
        ->and($media->getCustomProperty('titre'))->toBe('Capture de l’erreur');

    // Binding imbriqué : le media est résolu à travers la demande (scopeBindings).
    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.fichiers.download', [$demande, $media]))
        ->assertSuccessful();

    // Le même fichier atteint depuis la demande d'un autre client : 404.
    $autreDemande = DemandeIntervention::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.fichiers.download', [$autreDemande, $media]))
        ->assertNotFound();
});

it('refuse le dépôt d’une page HTML en fichier joint de sa demande', function (): void {
    Storage::fake('demandes-interventions-fichiers');

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->from(route('espace-client.demandes-interventions.edit', $demande))
        ->post(route('espace-client.demandes-interventions.fichiers.store', $demande), [
            'titre' => 'Page piégée',
            'fichier' => UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>'),
        ])
        ->assertSessionHasErrors('fichier');

    expect($demande->fresh()->fichiersJoints()->count())->toBe(0);
});
