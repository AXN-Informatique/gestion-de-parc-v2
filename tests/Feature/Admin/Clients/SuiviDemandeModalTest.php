<?php

declare(strict_types=1);

use App\Livewire\SuiviDemandeModal;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Espace « Suivi » d'une demande — comptes-rendus et fichiers joints
|--------------------------------------------------------------------------
|
| Remplace, sur la fiche de la demande, les blocs « Comptes-rendus
| d'intervention » et « Fichiers joints à la demande » : une carte résumé et
| une modale XL (liste en accordéon à gauche, volet ajout / modification à
| droite).
|
*/

beforeEach(function (): void {
    Storage::fake('demandes-interventions-fichiers');
    actingAsUserWith(['access admin', 'manage clients']);
    $this->client = Client::factory()->create();
    $this->demande = DemandeIntervention::factory()->for($this->client)->create();
});

function suivi(): Testable
{
    return Livewire::test(SuiviDemandeModal::class, ['client' => test()->client, 'demande' => test()->demande]);
}

it('remplace les deux blocs de la fiche par la carte et l’espace « Suivi »', function (): void {
    Intervention::factory()->for($this->demande)->create(['compte_rendu' => 'Dernier passage témoin']);

    $this->get(route('admin.clients.demandes-interventions.edit', [$this->client, $this->demande]))
        ->assertSuccessful()
        ->assertSeeLivewire(SuiviDemandeModal::class)
        ->assertSee('Dernier passage témoin')
        ->assertSee("\$dispatch('ouvrir-suivi', { onglet: 'fichiers', ajout: true })", false)
        ->assertDontSee('Fichiers joints à la demande');

    expect(Route::has('admin.clients.demandes-interventions.fichiers.store'))->toBeFalse()
        ->and(Route::has('admin.clients.demandes-interventions.fichiers.download'))->toBeTrue();
});

it('ajoute un compte-rendu numéroté à la suite et revient à l’ajout', function (): void {
    Intervention::factory()->for($this->demande)->create(['numero_sequence' => 2]);

    suivi()
        ->set('champs.date_realisation', '2026-11-30')
        ->set('champs.sujet', 'Réseau')
        ->call('enregistrerCompteRendu')
        ->assertHasNoErrors()
        ->assertSet('mode', 'ajout')
        ->assertSet('modifie', true)
        ->assertDispatched('suivi-toast');

    expect($this->demande->interventions()->where('numero_sequence', 3)->value('sujet'))->toBe('Réseau');
});

it('modifie un compte-rendu dans le volet', function (): void {
    $intervention = Intervention::factory()->for($this->demande)->create([
        'sujet' => 'Logiciel',
        'compte_rendu' => 'Avant',
        'date_realisation' => '2026-11-01',
    ]);

    suivi()
        ->call('modifierCompteRendu', $intervention->id)
        ->assertSet('mode', 'modification')
        ->assertSet('champs.compte_rendu', 'Avant')
        ->assertSet('champs.date_realisation', '2026-11-01')
        ->assertSee('Modifier le compte-rendu n° '.$intervention->numero_sequence)
        ->set('champs.compte_rendu', 'Après')
        ->call('enregistrerCompteRendu')
        ->assertHasNoErrors()
        ->assertSet('mode', 'ajout');

    expect($intervention->refresh()->compte_rendu)->toBe('Après')
        ->and($this->demande->interventions()->count())->toBe(1);
});

it('refuse de modifier le compte-rendu d’une autre demande', function (): void {
    $etranger = Intervention::factory()->create();

    suivi()->call('modifierCompteRendu', $etranger->id);
})->throws(ModelNotFoundException::class);

it('exige la date de réalisation', function (): void {
    suivi()
        ->call('enregistrerCompteRendu')
        ->assertHasErrors('date_realisation');

    expect($this->demande->interventions()->count())->toBe(0);
});

it('joint, renomme, remplace puis supprime un fichier', function (): void {
    $composant = suivi()
        ->call('choisirOnglet', SuiviDemandeModal::ONGLET_FICHIERS)
        ->set('fichierTitre', 'Bon de livraison')
        ->set('fichier', UploadedFile::fake()->create('bon.pdf', 100, 'application/pdf'))
        ->call('enregistrerFichier')
        ->assertHasNoErrors();

    $media = $this->demande->refresh()->fichiersJoints()->sole();

    expect($media->getCustomProperty('titre'))->toBe('Bon de livraison')
        ->and($media->getCustomProperty('date_revision'))->toBeNull();

    // Renommage seul : même media.
    $composant->call('modifierFichier', $media->id)
        ->assertSet('fichierTitre', 'Bon de livraison')
        ->set('fichierTitre', 'Bon de livraison signé')
        ->call('enregistrerFichier')
        ->assertHasNoErrors();

    expect($this->demande->refresh()->fichiersJoints()->sole()->getCustomProperty('titre'))->toBe('Bon de livraison signé');

    // Remplacement : nouveau media révisé, l'ancien retiré.
    $composant->call('modifierFichier', $media->id)
        ->set('fichier', UploadedFile::fake()->create('bon-v2.pdf', 120, 'application/pdf'))
        ->call('enregistrerFichier')
        ->assertHasNoErrors();

    $remplacant = $this->demande->refresh()->fichiersJoints()->sole();

    expect($remplacant->id)->not->toBe($media->id)
        ->and($remplacant->file_name)->toBe('bon-v2.pdf')
        ->and($remplacant->getCustomProperty('date_revision'))->not->toBeNull();

    $composant->call('supprimerFichier', $remplacant->id)->assertDispatched('suivi-toast');

    expect($this->demande->refresh()->fichiersJoints())->toBeEmpty();
});

it('exige un titre et un fichier pour joindre un document', function (): void {
    suivi()
        ->call('choisirOnglet', SuiviDemandeModal::ONGLET_FICHIERS)
        ->call('enregistrerFichier')
        ->assertHasErrors(['fichierTitre', 'fichier']);
});

it('n’est accessible qu’avec le droit de gérer les clients', function (): void {
    actingAsUserWith(['access admin']);

    suivi()->assertForbidden();
});
