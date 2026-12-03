<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Procedure;
use App\Services\FichiersJoints;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function (): void {
    Storage::fake('demandes-interventions-fichiers');
    Storage::fake('procedures-fichiers');
    $this->service = app(FichiersJoints::class);
    $this->demande = DemandeIntervention::factory()->for(Client::factory())->create();
});

it('ajoute un fichier titré, non révisé', function (): void {
    $media = $this->service->enregistrer($this->demande, 'Devis', UploadedFile::fake()->create('devis.pdf', 10));

    expect($media->collection_name)->toBe(DemandeIntervention::COLLECTION_FICHIERS_JOINTS)
        ->and($media->getCustomProperty('titre'))->toBe('Devis')
        ->and($media->getCustomProperty('date_revision'))->toBeNull();
});

it('remplace un fichier : nouveau media daté du jour, ancien supprimé', function (): void {
    $this->travelTo('2026-12-03 10:00');
    $ancien = $this->service->enregistrer($this->demande, 'Devis', UploadedFile::fake()->create('v1.pdf', 10));

    $nouveau = $this->service->enregistrer($this->demande, 'Devis v2', UploadedFile::fake()->create('v2.pdf', 10), $ancien);

    expect($nouveau->id)->not->toBe($ancien->id)
        ->and($nouveau->getCustomProperty('titre'))->toBe('Devis v2')
        ->and($nouveau->getCustomProperty('date_revision'))->toBe('2026-12-03')
        ->and($this->demande->fresh()->fichiersJoints()->pluck('id')->all())->toBe([$nouveau->id]);
});

it('renomme un fichier sans en changer le binaire', function (): void {
    $media = $this->service->enregistrer($this->demande, 'Devis', UploadedFile::fake()->create('devis.pdf', 10));

    $renomme = $this->service->enregistrer($this->demande, 'Devis signé', null, $media);

    expect($renomme->id)->toBe($media->id)
        ->and($media->fresh()->getCustomProperty('titre'))->toBe('Devis signé')
        ->and($media->fresh()->file_name)->toBe('devis.pdf');
});

it('refuse un enregistrement sans fichier ni fichier existant', function (): void {
    $this->service->enregistrer($this->demande, 'Vide', null);
})->throws(LogicException::class);

it('ne reconnaît que les fichiers joints du modèle lui-même', function (): void {
    $media = $this->service->enregistrer($this->demande, 'Devis', UploadedFile::fake()->create('devis.pdf', 10));
    $autreDemande = DemandeIntervention::factory()->for(Client::factory())->create();
    $procedure = Procedure::factory()->for(Client::factory())->create(['id' => $this->demande->id]);

    expect($this->service->appartient($this->demande, $media))->toBeTrue()
        ->and($this->service->appartient($autreDemande, $media))->toBeFalse()
        // Même identifiant, autre modèle : refusé par le type.
        ->and($this->service->appartient($procedure, $media))->toBeFalse();

    $media->collection_name = 'autre-collection';
    expect($this->service->appartient($this->demande, $media))->toBeFalse();
});

it('trouve un fichier joint par son identifiant, 404 sinon', function (): void {
    $media = $this->service->enregistrer($this->demande, 'Devis', UploadedFile::fake()->create('devis.pdf', 10));

    expect($this->service->trouver($this->demande, $media->id)->id)->toBe($media->id);

    $this->service->trouver(DemandeIntervention::factory()->for(Client::factory())->create(), $media->id);
})->throws(NotFoundHttpException::class);
