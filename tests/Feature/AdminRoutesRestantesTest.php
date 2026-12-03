<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\ObjetCompteRendu;
use App\Models\Poste;
use App\Models\Procedure;
use App\Models\Utilisateur;
use App\Services\FichiersJoints;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Routes jusqu'ici sans test : formulaires, fiche d'intervention, exports,
| fichiers des comptes-rendus (admin) et déconnexion du portail client
|--------------------------------------------------------------------------
*/

it('affiche les formulaires d’ajout et de modification des utilisateurs et objets du compte rendu', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $utilisateur = Utilisateur::factory()->for($client)->create();
    $objet = ObjetCompteRendu::factory()->for($client)->create();

    $this->get(route('admin.clients.utilisateurs.create', $client))->assertSuccessful();
    $this->get(route('admin.clients.utilisateurs.edit', [$client, $utilisateur]))->assertSuccessful();
    $this->get(route('admin.clients.objets-compte-rendu.create', $client))->assertSuccessful();
    $this->get(route('admin.clients.objets-compte-rendu.edit', [$client, $objet]))->assertSuccessful();
});

it('rend la fiche d’intervention en HTML et en PDF dans le back-office', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande, 'demandeIntervention')->create();
    $parametres = [$client, $demande, $intervention];

    $this->get(route('admin.clients.demandes-interventions.interventions.fiche', $parametres))->assertSuccessful();
    $this->get(route('admin.clients.demandes-interventions.interventions.fiche.pdf', $parametres))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
});

it('exporte les postes d’un client et le journal des connexions', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    Poste::factory()->for($client)->create();

    $this->get(route('admin.clients.postes.export', $client))->assertSuccessful()->assertDownload();
    $this->get(route('admin.clients.journal-connexions.export'))->assertSuccessful()->assertDownload();
});

it('ajoute, renomme, télécharge puis supprime un fichier de compte-rendu', function (): void {
    Storage::fake('interventions-fichiers');
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande, 'demandeIntervention')->create();
    $parametres = [$client, $demande, $intervention];
    $retour = route('admin.clients.demandes-interventions.interventions.edit', $parametres);

    $this->post(route('admin.clients.demandes-interventions.interventions.fichiers.store', $parametres), [
        'titre' => 'Rapport',
        'fichier' => UploadedFile::fake()->create('rapport.pdf', 10, 'application/pdf'),
    ])->assertRedirect($retour);

    $media = $intervention->fresh()->fichiersJoints()->sole();

    $this->put(route('admin.clients.demandes-interventions.interventions.fichiers.update', [...$parametres, $media]), ['titre' => 'Rapport final'])
        ->assertRedirect($retour);
    expect($media->fresh()->getCustomProperty('titre'))->toBe('Rapport final');

    $this->get(route('admin.clients.demandes-interventions.interventions.fichiers.download', [...$parametres, $media]))->assertSuccessful();

    $this->delete(route('admin.clients.demandes-interventions.interventions.fichiers.destroy', [...$parametres, $media]))
        ->assertRedirect($retour);
    expect($intervention->fresh()->fichiersJoints())->toBeEmpty();
});

it('télécharge le fichier joint d’une procédure depuis le back-office, 404 via un autre client', function (): void {
    Storage::fake('procedures-fichiers');
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->create();
    $media = app(FichiersJoints::class)->enregistrer($procedure, 'Schéma', UploadedFile::fake()->create('schema.pdf', 10));

    $this->get(route('admin.clients.procedures.fichiers.download', [$client, $procedure, $media]))->assertSuccessful();
    $this->get(route('admin.clients.procedures.fichiers.download', [Client::factory()->create(), $procedure, $media]))->assertNotFound();
});

it('déconnecte le client du portail', function (): void {
    $client = Client::factory()->create();

    $this->actingAs($client, 'client')
        ->post(route('espace-client.logout'))
        ->assertRedirect(route('espace-client.login'));

    $this->assertGuest('client');
});
