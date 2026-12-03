<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\FichiersJoints;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
|--------------------------------------------------------------------------
| Portail client : isolation des demandes, comptes-rendus et fichiers joints
|--------------------------------------------------------------------------
|
| Un client ne doit ni lire ni modifier ce qui appartient à un autre client :
| la policy répond 403, le binding imbriqué 404 (média ou compte-rendu rattaché
| à une autre demande). Les deux sont des refus ; on vérifie surtout qu'aucune
| donnée ne fuit ni ne change.
|
*/

beforeEach(function (): void {
    Storage::fake('demandes-interventions-fichiers');
    Storage::fake('interventions-fichiers');

    $this->client = Client::factory()->create();
    $this->autreDemande = DemandeIntervention::factory()->for(Client::factory())->create(['titre' => 'Titre d’origine']);
    $this->autreIntervention = Intervention::factory()->for($this->autreDemande, 'demandeIntervention')->create();
    $this->autreFichier = app(FichiersJoints::class)
        ->enregistrer($this->autreDemande, 'Document confidentiel', UploadedFile::fake()->create('secret.pdf', 10));
});

function expectRefus(TestResponse $reponse): void
{
    expect($reponse->status())->toBeIn([403, 404]);
}

it('refuse la modification de la demande d’un autre client', function (): void {
    expectRefus($this->actingAs($this->client, 'client')
        ->put(route('espace-client.demandes-interventions.update', $this->autreDemande), [
            'titre' => 'Titre piraté',
            'date_demande' => '2026-09-22',
            'description' => 'x',
        ]));

    expect($this->autreDemande->fresh()->titre)->toBe('Titre d’origine');
});

it('refuse de renommer ou supprimer le fichier joint d’un autre client', function (): void {
    $parametres = [$this->autreDemande, $this->autreFichier];

    expectRefus($this->actingAs($this->client, 'client')
        ->put(route('espace-client.demandes-interventions.fichiers.update', $parametres), ['titre' => 'Renommé']));
    expectRefus($this->actingAs($this->client, 'client')
        ->delete(route('espace-client.demandes-interventions.fichiers.destroy', $parametres)));

    expect($this->autreFichier->fresh())->not->toBeNull()
        ->and($this->autreFichier->fresh()->getCustomProperty('titre'))->toBe('Document confidentiel');
});

it('refuse de passer par sa propre demande pour atteindre le fichier d’un autre client', function (): void {
    $maDemande = DemandeIntervention::factory()->for($this->client)->create();

    expectRefus($this->actingAs($this->client, 'client')
        ->delete(route('espace-client.demandes-interventions.fichiers.destroy', [$maDemande, $this->autreFichier])));

    expect($this->autreFichier->fresh())->not->toBeNull();
});

it('refuse la fiche d’intervention d’un autre client, en HTML comme en PDF', function (): void {
    $parametres = [$this->autreDemande, $this->autreIntervention];

    expectRefus($this->actingAs($this->client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.fiche', $parametres)));
    expectRefus($this->actingAs($this->client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.fiche.pdf', $parametres)));
});

it('refuse le téléchargement du fichier d’un compte-rendu d’un autre client', function (): void {
    $fichier = app(FichiersJoints::class)
        ->enregistrer($this->autreIntervention, 'Rapport', UploadedFile::fake()->create('rapport.pdf', 10));

    expectRefus($this->actingAs($this->client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.fichiers.download', [$this->autreDemande, $this->autreIntervention, $fichier])));
});

it('rend la fiche d’intervention de sa propre demande', function (): void {
    $demande = DemandeIntervention::factory()->for($this->client)->create();
    $intervention = Intervention::factory()->for($demande, 'demandeIntervention')->create();

    $this->actingAs($this->client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.fiche', [$demande, $intervention]))
        ->assertSuccessful();
    $this->actingAs($this->client, 'client')
        ->get(route('espace-client.demandes-interventions.interventions.fiche.pdf', [$demande, $intervention]))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
});
