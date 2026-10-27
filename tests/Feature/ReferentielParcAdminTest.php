<?php

declare(strict_types=1);

use App\Enums\FamilleListe;
use App\Models\Ecran;
use App\Models\Liste;
use App\Models\ModelePoste;
use App\Models\Processeur;
use App\Models\TypePosteAvecEcran;

/*
|--------------------------------------------------------------------------
| Référentiel « gestion de parc » — interface d'administration
|--------------------------------------------------------------------------
|
| Le legacy réservait tout le domaine au Super-Administrateur (RT-1) sans aucune
| granularité. Décision D2 : la permission « manage parameters » du starter porte
| l'ensemble du domaine, comme pour les autres écrans de paramètres.
|
*/

it('refuse le référentiel à un utilisateur sans « manage parameters »', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.parameters.referentiel.listes.list'))->assertForbidden();
    $this->get(route('admin.parameters.referentiel.processeurs.list'))->assertForbidden();
    $this->get(route('admin.parameters.referentiel.modeles-postes.list'))->assertForbidden();
    $this->get(route('admin.parameters.referentiel.types-postes-avec-ecran.list'))->assertForbidden();
});

it('redirige les invités vers la page de connexion', function (): void {
    $this->get(route('admin.parameters.referentiel.listes.list'))
        ->assertRedirect(route('auth.login'));
});

describe('avec la permission « manage parameters »', function (): void {
    beforeEach(function (): void {
        actingAsUserWith(['access admin', 'manage parameters']);
    });

    it('affiche la liste des éléments de listes', function (): void {
        $liste = Liste::factory()->create(['libelle' => 'Dell']);

        $this->get(route('admin.parameters.referentiel.listes.list'))
            ->assertSuccessful()
            ->assertSee($liste->libelle);
    });

    it('crée un élément de liste actif, sans indicateur dans le formulaire (RT-4b)', function (): void {
        $this->post(route('admin.parameters.referentiel.listes.store'), [
            'famille' => FamilleListe::Marque->value,
            'libelle' => 'Lenovo',
        ])->assertRedirect();

        $liste = Liste::query()->firstWhere('libelle', 'Lenovo');

        expect($liste->actif)->toBeTrue()
            ->and($liste->famille)->toBe(FamilleListe::Marque)
            ->and($liste->ordre)->toBe(0);
    });

    it('refuse une famille inconnue (le legacy ne permettait pas d’en créer)', function (): void {
        $this->post(route('admin.parameters.referentiel.listes.store'), [
            'famille' => 'famille_inventee',
            'libelle' => 'Lenovo',
        ])->assertSessionHasErrors('famille');
    });

    it('refuse un libellé vide, là où le legacy n’enregistrait rien sans le dire (RT-2)', function (): void {
        $this->post(route('admin.parameters.referentiel.listes.store'), [
            'famille' => FamilleListe::Marque->value,
            'libelle' => '',
        ])->assertSessionHasErrors('libelle');
    });

    it('interdit de changer la famille d’un élément référencé (D9)', function (): void {
        $marque = Liste::factory()->famille(FamilleListe::Marque)->create();
        Ecran::factory()->create(['marque_id' => $marque->id]);

        $this->put(route('admin.parameters.referentiel.listes.update', $marque), [
            'famille' => FamilleListe::Os->value,
            'libelle' => $marque->libelle,
            'ordre' => 0,
        ])->assertRedirect();

        expect($marque->refresh()->famille)->toBe(FamilleListe::Marque);
    });

    it('autorise le changement de famille d’un élément non référencé (D9)', function (): void {
        $marque = Liste::factory()->famille(FamilleListe::Marque)->create();

        $this->put(route('admin.parameters.referentiel.listes.update', $marque), [
            'famille' => FamilleListe::TypePoste->value,
            'libelle' => $marque->libelle,
            'ordre' => 0,
        ])->assertRedirect();

        expect($marque->refresh()->famille)->toBe(FamilleListe::TypePoste);
    });

    it('archive puis restaure un élément de liste', function (): void {
        $liste = Liste::factory()->create();

        $this->patch(route('admin.parameters.referentiel.listes.archive', $liste));

        $archive = Liste::withTrashed()->findOrFail($liste->id);

        expect(Liste::query()->whereKey($liste->id)->exists())->toBeFalse()
            ->and($archive->deleted_at)->not->toBeNull()
            ->and($archive->actif)->toBeFalse();

        $this->patch(route('admin.parameters.referentiel.listes.restore', $liste));

        expect(Liste::query()->whereKey($liste->id)->exists())->toBeTrue()
            ->and($liste->fresh()->actif)->toBeTrue();
    });

    it('affiche les archives d’un écran du référentiel', function (): void {
        $archive = Liste::factory()->trashed()->create(['libelle' => 'Compaq']);

        $this->get(route('admin.parameters.referentiel.listes.list'))
            ->assertSuccessful()
            ->assertDontSee($archive->libelle);

        $this->get(route('admin.parameters.referentiel.listes.archives'))
            ->assertSuccessful()
            ->assertSee($archive->libelle);
    });

    it('interdit d’accéder au remplacement d’un élément encore actif (RT-5)', function (): void {
        $liste = Liste::factory()->create();

        $this->get(route('admin.parameters.referentiel.listes.replace', $liste))->assertForbidden();
        $this->delete(route('admin.parameters.referentiel.listes.destroy', $liste))->assertForbidden();
    });

    it('réaffecte puis supprime un élément archivé en une seule opération (D41)', function (): void {
        $ancienne = Liste::factory()->famille(FamilleListe::Marque)->trashed()->create();
        $nouvelle = Liste::factory()->famille(FamilleListe::Marque)->create();
        $ecran = Ecran::factory()->create(['marque_id' => $ancienne->id]);

        $this->get(route('admin.parameters.referentiel.listes.replace', $ancienne))->assertSuccessful();

        $this->delete(route('admin.parameters.referentiel.listes.destroy', $ancienne), [
            'cible_id' => $nouvelle->id,
        ])->assertRedirect();

        expect($ecran->refresh()->marque_id)->toBe($nouvelle->id)
            ->and(Liste::query()->whereKey($ancienne->id)->exists())->toBeFalse();
    });

    it('affiche et crée un processeur, compatibilité Windows 11 incluse dès la création (D15)', function (): void {
        $this->get(route('admin.parameters.referentiel.processeurs.list'))->assertSuccessful();

        $this->post(route('admin.parameters.referentiel.processeurs.store'), [
            'nom' => 'Intel Core i5 10210U',
            'compatible_windows_11' => 1,
        ])->assertRedirect();

        $processeur = Processeur::query()->firstWhere('nom', 'Intel Core i5 10210U');

        expect($processeur->compatible_windows_11)->toBeTrue()
            ->and($processeur->actif)->toBeTrue();
    });

    it('refuse un processeur sans nom', function (): void {
        $this->post(route('admin.parameters.referentiel.processeurs.store'), ['nom' => ''])
            ->assertSessionHasErrors('nom');
    });

    it('autorise le remplacement d’un processeur archivé maintenant que la table `postes` est migrée (Phase 3)', function (): void {
        $processeur = Processeur::factory()->trashed()->create();

        // La garde « zéro référence » est démontrable depuis la Phase 3 : la table
        // `postes` existe (2026_09_18_110000_create_postes_tables.php).
        $this->get(route('admin.parameters.referentiel.processeurs.replace', $processeur))->assertSuccessful();
    });

    it('exige le type de poste à la création d’un modèle de poste (D20)', function (): void {
        $marque = Liste::factory()->famille(FamilleListe::Marque)->create();

        $this->post(route('admin.parameters.referentiel.modeles-postes.store'), [
            'marque_id' => $marque->id,
            'modele' => 'Optiplex 3040',
        ])->assertSessionHasErrors('type_poste_id');
    });

    it('signale le doublon de triplet au lieu de laisser remonter l’erreur SQL (D24)', function (): void {
        $modelePoste = ModelePoste::factory()->create(['modele' => 'Optiplex 3040']);

        $this->post(route('admin.parameters.referentiel.modeles-postes.store'), [
            'marque_id' => $modelePoste->marque_id,
            'type_poste_id' => $modelePoste->type_poste_id,
            'modele' => 'Optiplex 3040',
        ])->assertSessionHasErrors('modele');
    });

    it('accepte un modèle de poste sans libellé de modèle (D40)', function (): void {
        $marque = Liste::factory()->famille(FamilleListe::Marque)->create();
        $type = Liste::factory()->famille(FamilleListe::TypePoste)->create();

        $this->post(route('admin.parameters.referentiel.modeles-postes.store'), [
            'marque_id' => $marque->id,
            'type_poste_id' => $type->id,
            'modele' => '',
        ])->assertRedirect();

        expect(ModelePoste::query()->where('marque_id', $marque->id)->value('modele'))->toBe('');
    });

    it('affiche la liste des modèles de postes triée comme le legacy', function (): void {
        $modelePoste = ModelePoste::factory()->create();

        $this->get(route('admin.parameters.referentiel.modeles-postes.list'))
            ->assertSuccessful()
            ->assertSee($modelePoste->modele);
    });

    it('gère la liste blanche des types de postes exigeant un écran (D26)', function (): void {
        $typePoste = Liste::factory()->famille(FamilleListe::TypePoste)->create(['libelle' => 'PC']);

        $this->get(route('admin.parameters.referentiel.types-postes-avec-ecran.list'))
            ->assertSuccessful()
            ->assertSee('PC');

        $this->post(route('admin.parameters.referentiel.types-postes-avec-ecran.store', $typePoste))
            ->assertRedirect();

        expect(TypePosteAvecEcran::query()->where('type_poste_id', $typePoste->id)->exists())->toBeTrue();

        // Deuxième ajout : idempotent, l'unique de la table est respecté (D30)
        $this->post(route('admin.parameters.referentiel.types-postes-avec-ecran.store', $typePoste));

        expect(TypePosteAvecEcran::query()->where('type_poste_id', $typePoste->id)->count())->toBe(1);

        $this->delete(route('admin.parameters.referentiel.types-postes-avec-ecran.destroy', $typePoste))
            ->assertRedirect();

        expect(TypePosteAvecEcran::query()->where('type_poste_id', $typePoste->id)->exists())->toBeFalse();
    });

    it('affiche tous les écrans du référentiel sans erreur de rendu', function (): void {
        Liste::factory()->trashed()->create();
        $modelePoste = ModelePoste::factory()->trashed()->create();

        $this->get(route('admin.parameters.referentiel.listes.list'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.listes.archives'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.modeles-postes.list'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.modeles-postes.archives'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.processeurs.archives'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.logiciels.archives'))->assertSuccessful();
        // Le remplacement d'un modèle de poste est désormais autorisé : la table
        // `postes` est migrée depuis la Phase 3, l'absence de référence est
        // démontrable (D41).
        $this->get(route('admin.parameters.referentiel.modeles-postes.replace', $modelePoste))->assertSuccessful();
    });

    it('refuse d’inscrire un élément qui n’est pas un type de poste', function (): void {
        $marque = Liste::factory()->famille(FamilleListe::Marque)->create();

        $this->post(route('admin.parameters.referentiel.types-postes-avec-ecran.store', $marque))
            ->assertNotFound();
    });
});
