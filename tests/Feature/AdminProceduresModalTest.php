<?php

declare(strict_types=1);

use App\Livewire\ModificationProcedureModal;
use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Procédures d'un client (admin) — modification en modale
|--------------------------------------------------------------------------
*/

it('ouvre la modification en modale depuis la liste, sans écran dédié', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $procedure = Procedure::factory()->for($client = Client::factory()->create())->create();

    $this->get(route('admin.clients.procedures.list', $client))
        ->assertOk()
        ->assertSeeLivewire(ModificationProcedureModal::class)
        ->assertSee("\$dispatch('modifier-procedure', { id: {$procedure->id} })", false);

    expect(Route::has('admin.clients.procedures.edit'))->toBeFalse()
        ->and(Route::has('admin.clients.procedures.update'))->toBeFalse()
        ->and(Route::has('admin.clients.procedures.fichiers.store'))->toBeFalse();
});

it('modifie la procédure et remet la date de révision au jour', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->create(['visible_client' => false, 'date_revision' => null]);

    Livewire::test(ModificationProcedureModal::class, ['client' => $client])
        ->call('ouvrir', $procedure->id)
        ->assertSet('titre', $procedure->titre)
        ->set('titre', 'Sauvegardes quotidiennes')
        ->set('visibleClient', true)
        ->set('description', 'Vérifier le NAS chaque matin.')
        ->call('enregistrer')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.clients.procedures.list', $client));

    $procedure->refresh();

    expect($procedure->titre)->toBe('Sauvegardes quotidiennes')
        ->and($procedure->visible_client)->toBeTrue()
        ->and($procedure->description)->toBe('Vérifier le NAS chaque matin.')
        ->and($procedure->date_revision?->toDateString())->toBe(now()->toDateString());
});

it('exige un titre', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $procedure = Procedure::factory()->for($client = Client::factory()->create())->create();

    Livewire::test(ModificationProcedureModal::class, ['client' => $client])
        ->call('ouvrir', $procedure->id)
        ->set('titre', '')
        ->call('enregistrer')
        ->assertHasErrors(['titre' => 'required']);
});

it('refuse une procédure d’un autre client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();
    $autre = Procedure::factory()->for(Client::factory()->create())->create();

    Livewire::test(ModificationProcedureModal::class, ['client' => $client])
        ->call('ouvrir', $autre->id)
        ->assertNotFound();
});

it('ajoute, renomme puis supprime un fichier joint sans fermer la modale', function (): void {
    Storage::fake('procedures-fichiers');
    actingAsUserWith(['access admin', 'manage clients']);
    $procedure = Procedure::factory()->for($client = Client::factory()->create())->create();

    $composant = Livewire::test(ModificationProcedureModal::class, ['client' => $client])
        ->call('ouvrir', $procedure->id)
        ->set('fichierTitre', 'Schéma réseau')
        ->set('fichier', UploadedFile::fake()->create('schema.pdf', 100))
        ->call('enregistrerFichier')
        ->assertHasNoErrors()
        ->assertSet('modifie', true)
        ->assertDispatched('procedure-toast');

    $media = $procedure->fresh()->fichiersJoints()->sole();
    expect($media->getCustomProperty('titre'))->toBe('Schéma réseau');

    $composant->call('modifierFichier', $media->id)
        ->set('fichierTitre', 'Schéma réseau v2')
        ->call('enregistrerFichier')
        ->assertHasNoErrors();

    expect($media->fresh()->getCustomProperty('titre'))->toBe('Schéma réseau v2');

    $composant->call('supprimerFichier', $media->id);

    expect($procedure->fresh()->fichiersJoints())->toBeEmpty();
});

it('ouvre la modale sur la procédure créée, pour y joindre des fichiers', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $client = Client::factory()->create();

    $this->post(route('admin.clients.procedures.store', $client), ['titre' => 'Nouvelle procédure'])
        ->assertRedirect(route('admin.clients.procedures.list', $client))
        ->assertSessionHas('procedure-a-modifier', Procedure::where('titre', 'Nouvelle procédure')->value('id'));
});

it('réserve la modale aux gestionnaires de clients', function (): void {
    actingAsUserWith(['access admin']);
    $procedure = Procedure::factory()->for($client = Client::factory()->create())->create();

    Livewire::test(ModificationProcedureModal::class, ['client' => $client])
        ->call('ouvrir', $procedure->id)
        ->assertForbidden();
});

it('refuse un SVG en fichier joint de procédure', function (): void {
    Storage::fake('procedures-fichiers');
    actingAsUserWith(['access admin', 'manage clients']);
    $procedure = Procedure::factory()->for($client = Client::factory()->create())->create();

    Livewire::test(ModificationProcedureModal::class, ['client' => $client])
        ->call('ouvrir', $procedure->id)
        ->set('fichierTitre', 'Logo')
        ->set('fichier', UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'))
        ->call('enregistrerFichier')
        ->assertHasErrors('fichier');

    expect($procedure->fresh()->fichiersJoints()->count())->toBe(0);
});
