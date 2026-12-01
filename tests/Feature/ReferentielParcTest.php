<?php

declare(strict_types=1);

use App\Models\Ecran;
use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\Processeur;
use App\Models\SystemeExploitation;
use App\Models\TypePoste;
use App\Models\TypePosteAvecEcran;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Référentiel « gestion de parc » — couche données
|--------------------------------------------------------------------------
|
| Verrouille les règles métier transposées du legacy gestion-de-parc et les
| décisions de la section 6 du rapport d'analyse.
|
*/

it('crée un élément de liste actif par défaut (RT-4b)', function (): void {
    // Le legacy n'insérait jamais l'indicateur d'activité : un élément était
    // toujours créé actif, il était impossible de créer un élément inactif.
    $marque = Marque::factory()->create();

    expect($marque->actif)->toBeTrue();
});

it('exclut les éléments archivés des listes de saisie, sauf la valeur courante (RT-4d)', function (): void {
    $actif = Marque::factory()->create(['libelle' => 'Dell']);
    $archive = Marque::factory()->trashed()->create(['libelle' => 'Compaq']);

    expect(Marque::options())->toHaveKey($actif->id)
        ->and(Marque::options())->not->toHaveKey($archive->id)
        // …sauf lorsque l'élément archivé est la valeur enregistrée sur la fiche
        ->and(Marque::options($archive->id))->toHaveKey($archive->id)
        // …y compris lorsque plusieurs valeurs courantes sont couvertes en une requête
        ->and(Marque::options([$archive->id]))->toHaveKey($archive->id);
});

it('propose les éléments dans l’ordre de la liste, puis par libellé', function (): void {
    // L'ordre se règle par glisser-déposer ; à ordre égal (élément restauré),
    // le libellé départage.
    TypePoste::factory()->ordonne(2)->create(['libelle' => 'Portable']);
    TypePoste::factory()->ordonne(1)->create(['libelle' => 'PC']);
    TypePoste::factory()->ordonne(3)->create(['libelle' => 'Baie SAN']);
    TypePoste::factory()->ordonne(3)->create(['libelle' => 'Antenne']);

    expect(array_values(TypePoste::options()))
        ->toBe(['PC', 'Portable', 'Antenne', 'Baie SAN']);
});

it('isole chaque paramètre dans sa propre table', function (): void {
    Marque::factory()->create();
    SystemeExploitation::factory()->create();

    expect(Marque::query()->count())->toBe(1)
        ->and(SystemeExploitation::query()->count())->toBe(1);
});

it('empêche de supprimer un élément de référentiel encore actif (RT-5)', function (): void {
    $processeur = Processeur::factory()->create();

    $service = app(RemplacementReferentielService::class);

    expect($service->peutEtreSupprime($processeur))->toBeFalse()
        ->and($service->motifDeBlocage($processeur))->toContain('actif');
});

it('autorise la suppression d’un processeur archivé maintenant que la table `postes` est migrée (Phase 3)', function (): void {
    // Garde ajoutée en 2.0 : l'absence de référence n'était pas démontrable tant
    // que la table `postes` n'existait pas. Elle est migrée depuis la Phase 3
    // (2026_09_18_110000_create_postes_tables.php) : la garde ne bloque plus rien.
    $processeur = Processeur::factory()->trashed()->create();

    $service = app(RemplacementReferentielService::class);

    expect($service->tablesNonMigrees($processeur))->toBe([])
        ->and($service->peutEtreSupprime($processeur))->toBeTrue()
        ->and($service->motifDeBlocage($processeur))->toBeNull();
});

it('empêche de supprimer un élément de liste encore référencé', function (): void {
    $marque = Marque::factory()->trashed()->create();
    Ecran::factory()->create(['marque_id' => $marque->id]);

    $service = app(RemplacementReferentielService::class);

    // Les 4 tables qui référencent la famille « marque » sont migrées : le comptage
    // est donc démontrable.
    expect($service->tablesNonMigrees($marque))->toBe([])
        ->and($service->nombreDeReferences($marque))->toBe(1)
        ->and($service->peutEtreSupprime($marque))->toBeFalse()
        ->and($service->motifDeBlocage($marque))->toContain('encore utilisé');
});

it('autorise la suppression d’un élément archivé et non référencé', function (): void {
    $marque = Marque::factory()->trashed()->create();

    expect(app(RemplacementReferentielService::class)->peutEtreSupprime($marque))->toBeTrue();
});

it('réaffecte puis supprime en une seule opération (D41)', function (): void {
    $ancienne = Marque::factory()->trashed()->create();
    $nouvelle = Marque::factory()->create();
    $ecran = Ecran::factory()->create(['marque_id' => $ancienne->id]);

    app(RemplacementReferentielService::class)->remplacerEtSupprimer($ancienne, $nouvelle->id);

    expect($ecran->refresh()->marque_id)->toBe($nouvelle->id)
        // La ligne doit disparaître définitivement de la base, pas seulement du
        // scope par défaut (qui exclut déjà les éléments archivés) : un simple
        // second `delete()` sur un item déjà soft-supprimé passerait ce contrôle
        // sans jamais retirer la ligne (régression constatée).
        ->and(Marque::withTrashed()->whereKey($ancienne->id)->exists())->toBeFalse();
});

it('supprime définitivement un élément archivé et non référencé, sans réaffectation', function (): void {
    $processeur = Processeur::factory()->trashed()->create();

    app(RemplacementReferentielService::class)->remplacerEtSupprimer($processeur);

    expect(Processeur::withTrashed()->whereKey($processeur->id)->exists())->toBeFalse();
});

it('archive un élément de référentiel plutôt que de le supprimer réellement', function (): void {
    $processeur = Processeur::factory()->create();

    $processeur->delete();

    expect(Processeur::query()->whereKey($processeur->id)->exists())->toBeFalse()
        ->and(Processeur::withTrashed()->whereKey($processeur->id)->exists())->toBeTrue()
        ->and(Processeur::withTrashed()->find($processeur->id)->actif)->toBeFalse();
});

it('ne propose comme cibles de remplacement que les éléments non archivés de la même famille', function (): void {
    $source = Marque::factory()->trashed()->create();
    $cible = Marque::factory()->create();
    Marque::factory()->trashed()->create();
    SystemeExploitation::factory()->create();

    $cibles = app(RemplacementReferentielService::class)->ciblesDeRemplacement($source);

    expect($cibles->pluck('id')->all())->toBe([$cible->id]);
});

it('évite le N+1 sur les cibles de remplacement d’un modèle de poste (libelleComplet charge marque et typePoste)', function (): void {
    // `ModelePoste::libelleComplet()` accède à `marque` et `typePoste` : sans
    // eager loading, `ciblesDeRemplacement()` déclenche deux requêtes par
    // candidat lors du tri, soit potentiellement plusieurs milliers de
    // requêtes sur la table complète.
    $source = ModelePoste::factory()->trashed()->create();
    ModelePoste::factory()->count(30)->create();

    DB::enableQueryLog();

    app(RemplacementReferentielService::class)->ciblesDeRemplacement($source);

    $requetes = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($requetes)->toBeLessThan(10);
});

it('refuse une cible de remplacement invalide', function (): void {
    $source = Marque::factory()->trashed()->create();
    $autreFamille = SystemeExploitation::factory()->create();

    app(RemplacementReferentielService::class)->reaffecter($source, $autreFamille->id);
})->throws(RuntimeException::class);

it('détermine si un modèle de poste exige un écran (R-TPE-1)', function (): void {
    $typeAvecEcran = TypePoste::factory()->create(['libelle' => 'PC']);
    $typeSansEcran = TypePoste::factory()->create(['libelle' => 'Portable']);

    TypePosteAvecEcran::factory()->create(['type_poste_id' => $typeAvecEcran->id]);

    $avec = ModelePoste::factory()->create(['type_poste_id' => $typeAvecEcran->id]);
    $sans = ModelePoste::factory()->create(['type_poste_id' => $typeSansEcran->id]);

    expect($avec->exigeUnEcran())->toBeTrue()
        ->and($sans->exigeUnEcran())->toBeFalse();
});

it('compose le libellé d’un modèle de poste au format canonique (D22)', function (): void {
    $marque = Marque::factory()->create(['libelle' => 'Dell']);
    $type = TypePoste::factory()->create(['libelle' => 'PC']);

    $modelePoste = ModelePoste::factory()->create([
        'marque_id' => $marque->id,
        'type_poste_id' => $type->id,
        'modele' => 'Optiplex 3040',
    ]);

    expect($modelePoste->libelleComplet())->toBe('Dell - Optiplex 3040 - (PC)');
});

it('interdit deux fois le même triplet marque / type / modèle (R14-1)', function (): void {
    $modelePoste = ModelePoste::factory()->create(['modele' => 'Optiplex 3040']);

    ModelePoste::factory()->create([
        'marque_id' => $modelePoste->marque_id,
        'type_poste_id' => $modelePoste->type_poste_id,
        'modele' => 'Optiplex 3040',
    ]);
})->throws(QueryException::class);

it('interdit deux inscriptions du même type de poste dans la liste blanche (D30)', function (): void {
    $inscription = TypePosteAvecEcran::factory()->create();

    TypePosteAvecEcran::factory()->create(['type_poste_id' => $inscription->type_poste_id]);
})->throws(QueryException::class);

it('renseigne les colonnes de traçabilité ajoutées en 2.0 (D6)', function (): void {
    // Le legacy n'avait ni timestamps ni auteur sur aucune table du référentiel.
    $user = actingAsUserWith();

    $processeur = new Processeur(['nom' => 'Intel Core i7 1165G7']);
    $processeur->save();

    expect(Schema::hasColumns('processeurs', ['created_at', 'updated_at', 'created_by', 'updated_by']))->toBeTrue()
        ->and($processeur->created_at)->not->toBeNull()
        ->and($processeur->created_by)->toBe($user->id)
        ->and($processeur->createdBy->is($user))->toBeTrue();
});

it('convertit les indicateurs en booléens (D7)', function (): void {
    $processeur = Processeur::factory()->compatibleWindows11()->create();

    expect($processeur->refresh()->compatible_windows_11)->toBeTrue()
        ->and($processeur->actif)->toBeTrue();
});
