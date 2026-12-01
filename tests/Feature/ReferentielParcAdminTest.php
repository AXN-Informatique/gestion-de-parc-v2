<?php

declare(strict_types=1);

use App\Enums\TypeParametreSimple;
use App\Models\Ecran;
use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\Processeur;
use App\Models\SystemeExploitation;
use App\Models\TypePoste;
use App\Models\TypePosteAvecEcran;
use Illuminate\Support\Facades\Route;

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

/**
 * URL d'un écran de paramètre simple.
 *
 * @param  array<string, mixed>  $parametres
 */
function routeParametre(string $action, TypeParametreSimple $parametre, array $parametres = []): string
{
    return route('admin.parameters.referentiel.parametres-simples.'.$action, ['parametre' => $parametre, ...$parametres]);
}

it('refuse le référentiel à un utilisateur sans « manage parameters »', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(routeParametre('list', TypeParametreSimple::Marque))->assertForbidden();
    $this->get(route('admin.parameters.referentiel.processeurs.list'))->assertForbidden();
    $this->get(route('admin.parameters.referentiel.modeles-postes.list'))->assertForbidden();
    $this->get(route('admin.parameters.referentiel.types-postes-avec-ecran.list'))->assertForbidden();
});

it('redirige les invités vers la page de connexion', function (): void {
    $this->get(routeParametre('list', TypeParametreSimple::Marque))
        ->assertRedirect(route('auth.login'));
});

it('ne connaît plus la rubrique « Listes »', function (): void {
    actingAsUserWith(['access admin', 'manage parameters']);

    expect(Route::has('admin.parameters.referentiel.listes.list'))->toBeFalse();

    $this->get('/admin/parametres/referentiel-parc/listes')->assertNotFound();
});

describe('avec la permission « manage parameters »', function (): void {
    beforeEach(function (): void {
        actingAsUserWith(['access admin', 'manage parameters']);
    });

    it('affiche chaque paramètre simple sur son propre écran', function (TypeParametreSimple $parametre): void {
        $element = $parametre->modele()::factory()->create(['libelle' => 'Élément témoin']);

        $this->get(routeParametre('list', $parametre))
            ->assertSuccessful()
            ->assertSee($parametre->libellePluriel())
            ->assertSee($element->libelle)
            ->assertSee('class="modal fade" id="parametre-simple-modal-create"', false);

        $this->get(routeParametre('archives', $parametre))->assertSuccessful();
    })->with(TypeParametreSimple::cases());

    it('n’affiche que les éléments du paramètre courant', function (): void {
        Marque::factory()->create(['libelle' => 'Dell']);
        SystemeExploitation::factory()->create(['libelle' => 'Windows 11']);

        $this->get(routeParametre('list', TypeParametreSimple::Marque))
            ->assertSee('Dell')
            ->assertDontSee('Windows 11');
    });

    it('liste les paramètres dans le menu, par rubrique et par ordre alphabétique', function (): void {
        $this->get(routeParametre('list', TypeParametreSimple::Marque))
            // Rubriques puis entrées par ordre alphabétique, accents ignorés.
            ->assertSeeInOrder([
                'Contrats', 'États de contrats de maintenance', 'Modes de paiement', 'Périodicités de contrats de maintenance', 'Types de contrats de maintenance',
                'Interventions', 'États de tâches',
                'Logiciels', 'Éditeurs de logiciels', 'Logiciels', 'Types de licences',
                'Matériel', 'Marques', 'Modèles de postes', 'Processeurs', 'Protocoles', 'Systèmes d’exploitation',
                'Technologies d’imprimantes', 'Types de mémoire', 'Types de périphériques', 'Types de postes', 'Types de postes avec écran',
            ])
            // Sans droit sur les réglages ni les langues, pas de rubrique « Application ».
            ->assertDontSee('>Application<', false)
            ->assertDontSee('>Listes<', false);
    });

    it('anime les modales de formulaire du référentiel (classe fade de Bootstrap)', function (string $routeName, string $modalId): void {
        $this->get(route($routeName))
            ->assertSuccessful()
            ->assertSee('class="modal fade" id="'.$modalId.'"', false);
    })->with([
        ['admin.parameters.referentiel.logiciels.list', 'referentiel-logiciels-modal-create'],
        ['admin.parameters.referentiel.processeurs.list', 'referentiel-processeurs-modal-create'],
        ['admin.parameters.referentiel.modeles-postes.list', 'referentiel-modeles-postes-modal-create'],
    ]);

    it('crée un élément actif, placé en fin de liste (RT-4b)', function (): void {
        Marque::factory()->ordonne(5)->create();

        $this->post(routeParametre('store', TypeParametreSimple::Marque), [
            'libelle' => 'Lenovo',
        ])->assertRedirect(routeParametre('list', TypeParametreSimple::Marque));

        $marque = Marque::query()->firstWhere('libelle', 'Lenovo');

        expect($marque->actif)->toBeTrue()
            ->and($marque->ordre)->toBe(6);
    });

    it('refuse un libellé vide, là où le legacy n’enregistrait rien sans le dire (RT-2)', function (): void {
        $this->post(routeParametre('store', TypeParametreSimple::Marque), [
            'libelle' => '',
        ])->assertSessionHasErrors('libelle');
    });

    it('modifie le libellé d’un élément', function (): void {
        $marque = Marque::factory()->create(['libelle' => 'Del']);

        $this->put(routeParametre('update', TypeParametreSimple::Marque, ['element' => $marque->id]), [
            'libelle' => 'Dell',
        ])->assertRedirect();

        expect($marque->refresh()->libelle)->toBe('Dell');
    });

    it('ne trouve pas un élément sous un autre paramètre', function (): void {
        $marque = Marque::factory()->create();

        $this->put(routeParametre('update', TypeParametreSimple::SystemeExploitation, ['element' => $marque->id + 1000]), [
            'libelle' => 'Dell',
        ])->assertNotFound();
    });

    it('enregistre l’ordre issu du glisser-déposer', function (): void {
        $pc = TypePoste::factory()->ordonne(1)->create(['libelle' => 'PC']);
        $portable = TypePoste::factory()->ordonne(2)->create(['libelle' => 'Portable']);
        $serveur = TypePoste::factory()->ordonne(3)->create(['libelle' => 'Serveur']);

        $this->patchJson(routeParametre('sort', TypeParametreSimple::TypePoste), [
            'sort' => [$serveur->id, $pc->id, $portable->id],
        ])->assertSuccessful();

        expect(array_values(TypePoste::options()))->toBe(['Serveur', 'PC', 'Portable']);
    });

    it('affiche la poignée de glisser-déposer, sauf pendant une recherche', function (): void {
        Marque::factory()->create(['libelle' => 'Dell']);

        $this->get(routeParametre('list', TypeParametreSimple::Marque))
            ->assertSee('sortable-handle', false)
            ->assertSee('aria-label="Déplacer « Dell » (flèches haut et bas)"', false)
            ->assertSee('Sortable.create', false)
            ->assertSee('Ordre enregistré.');

        $this->get(routeParametre('list', TypeParametreSimple::Marque, ['s' => 'Dell']))
            ->assertSee('Dell')
            ->assertDontSee('sortable-handle', false)
            ->assertDontSee('Sortable.create', false);
    });

    it('refuse un ordre contenant un élément d’un autre paramètre', function (): void {
        $marque = Marque::factory()->create();

        $this->patchJson(routeParametre('sort', TypeParametreSimple::SystemeExploitation), [
            'sort' => [$marque->id + 1000],
        ])->assertNotFound();
    });

    it('archive puis restaure un élément', function (): void {
        $marque = Marque::factory()->create();

        $this->patch(routeParametre('archive', TypeParametreSimple::Marque, ['element' => $marque->id]));

        $archive = Marque::withTrashed()->findOrFail($marque->id);

        expect(Marque::query()->whereKey($marque->id)->exists())->toBeFalse()
            ->and($archive->deleted_at)->not->toBeNull()
            ->and($archive->actif)->toBeFalse();

        $this->patch(routeParametre('restore', TypeParametreSimple::Marque, ['element' => $marque->id]));

        expect(Marque::query()->whereKey($marque->id)->exists())->toBeTrue()
            ->and($marque->fresh()->actif)->toBeTrue();
    });

    it('affiche les archives d’un écran du référentiel', function (): void {
        $archive = Marque::factory()->trashed()->create(['libelle' => 'Compaq']);

        $this->get(routeParametre('list', TypeParametreSimple::Marque))
            ->assertSuccessful()
            ->assertDontSee($archive->libelle);

        $this->get(routeParametre('archives', TypeParametreSimple::Marque))
            ->assertSuccessful()
            ->assertSee($archive->libelle);
    });

    it('interdit d’accéder au remplacement d’un élément encore actif (RT-5)', function (): void {
        $marque = Marque::factory()->create();

        $this->get(routeParametre('replace', TypeParametreSimple::Marque, ['element' => $marque->id]))->assertForbidden();
        $this->delete(routeParametre('destroy', TypeParametreSimple::Marque, ['element' => $marque->id]))->assertForbidden();
    });

    it('détaille les fiches à rattacher et annonce une suppression définitive', function (): void {
        $ancienne = Marque::factory()->trashed()->create(['libelle' => 'Compaq']);
        Marque::factory()->create(['libelle' => 'HP']);
        Ecran::factory()->count(2)->create(['marque_id' => $ancienne->id]);
        ModelePoste::factory()->create(['marque_id' => $ancienne->id]);

        $this->get(routeParametre('replace', TypeParametreSimple::Marque, ['element' => $ancienne->id]))
            ->assertSuccessful()
            ->assertSee('« Compaq »', false)
            ->assertSee('<strong>3</strong>', false)
            ->assertSee('2 écrans')
            ->assertSee('1 modèles de postes')
            ->assertSee('La suppression est définitive')
            ->assertSee('<select name="cible_id" id="cible_id" class="form-select" required>', false)
            ->assertSee('confirm-modal-parametre-simple-remplacer', false);
    });

    it('réaffecte puis supprime un élément archivé en une seule opération (D41)', function (): void {
        $ancienne = Marque::factory()->trashed()->create();
        $nouvelle = Marque::factory()->create();
        $ecran = Ecran::factory()->create(['marque_id' => $ancienne->id]);

        $this->get(routeParametre('replace', TypeParametreSimple::Marque, ['element' => $ancienne->id]))->assertSuccessful();

        $this->delete(routeParametre('destroy', TypeParametreSimple::Marque, ['element' => $ancienne->id]), [
            'cible_id' => $nouvelle->id,
        ])->assertRedirect();

        expect($ecran->refresh()->marque_id)->toBe($nouvelle->id)
            ->and(Marque::withTrashed()->whereKey($ancienne->id)->exists())->toBeFalse();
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
        $marque = Marque::factory()->create();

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
        $marque = Marque::factory()->create();
        $type = TypePoste::factory()->create();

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
        $typePoste = TypePoste::factory()->create(['libelle' => 'PC']);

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
        Marque::factory()->trashed()->create();
        $modelePoste = ModelePoste::factory()->trashed()->create();

        $this->get(routeParametre('list', TypeParametreSimple::Marque))->assertSuccessful();
        $this->get(routeParametre('archives', TypeParametreSimple::Marque))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.modeles-postes.list'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.modeles-postes.archives'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.processeurs.archives'))->assertSuccessful();
        $this->get(route('admin.parameters.referentiel.logiciels.archives'))->assertSuccessful();
        // Le remplacement d'un modèle de poste est désormais autorisé : la table
        // `postes` est migrée depuis la Phase 3, l'absence de référence est
        // démontrable (D41).
        $this->get(route('admin.parameters.referentiel.modeles-postes.replace', $modelePoste))->assertSuccessful();
    });

    it('refuse d’inscrire un type de poste inexistant', function (): void {
        $this->post(route('admin.parameters.referentiel.types-postes-avec-ecran.store', 999))
            ->assertNotFound();
    });
});
