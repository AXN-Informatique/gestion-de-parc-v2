<?php

declare(strict_types=1);

use App\Enums\TypeParametreSimple;
use App\Http\Controllers\Admin\Parameters\Referentiel\LogicielsController;
use App\Http\Controllers\Admin\Parameters\Referentiel\ModelesPostesController;
use App\Http\Controllers\Admin\Parameters\Referentiel\ParametresSimplesController;
use App\Http\Controllers\Admin\Parameters\Referentiel\ProcesseursController;
use App\Http\Controllers\Admin\Parameters\Referentiel\TypesPostesAvecEcranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Référentiel « gestion de parc »
|--------------------------------------------------------------------------
|
| Transposition du menu « Paramètres » du legacy gestion-de-parc, réservé au
| Super-Administrateur (RT-1). L'accès repose ici sur la permission
| « manage parameters » portée par le groupe parent (décision D2) : le legacy
| n'avait aucune granularité, aucune n'est inventée.
|
| Voir references/gestion-de-parc/ANALYSE-PARAMETRES.md § 6 pour les décisions.
|
*/

// Redirection vers la première rubrique
Route::redirect('/', '/admin/parametres/referentiel-parc/'.TypeParametreSimple::Marque->value)->name('index');

// Processeurs (legacy t04_processeur / processeur.php)
Route::prefix('processeurs')
    ->name('processeurs.')
    ->group(function (): void {
        Route::get('/', [ProcesseursController::class, 'list'])->name('list');
        Route::get('/archives', [ProcesseursController::class, 'archives'])->name('archives');

        // Création et modification se font en modale depuis la liste : il n'y a
        // plus de route GET vers un formulaire dédié.
        Route::post('/ajouter', [ProcesseursController::class, 'store'])->name('store');

        Route::prefix('/{processeur}')
            ->where(['processeur' => '[0-9]+'])
            ->group(function (): void {
                Route::put('/modifier', [ProcesseursController::class, 'update'])->name('update');
                Route::patch('/archiver', [ProcesseursController::class, 'archive'])->name('archive');

                // Restauration, remplacement et suppression portent sur un élément
                // archivé : la résolution du modèle doit inclure la corbeille.
                Route::patch('/restaurer', [ProcesseursController::class, 'restore'])->name('restore')->withTrashed();
                Route::get('/remplacer', [ProcesseursController::class, 'replaceForm'])->name('replace')->withTrashed();
                Route::delete('/supprimer', [ProcesseursController::class, 'destroy'])->name('destroy')->withTrashed();
            });
    });

// Logiciels (legacy t08_logiciel / logiciel.php, logiciel_pop.php,
// modif_logiciel_pop.php) — catalogue global, pas les licences d'un client
Route::prefix('logiciels')
    ->name('logiciels.')
    ->group(function (): void {
        Route::get('/', [LogicielsController::class, 'list'])->name('list');
        Route::get('/archives', [LogicielsController::class, 'archives'])->name('archives');

        // Création et modification se font en modale depuis la liste : il n'y a
        // plus de route GET vers un formulaire dédié.
        Route::post('/ajouter', [LogicielsController::class, 'store'])->name('store');

        Route::prefix('/{logiciel}')
            ->where(['logiciel' => '[0-9]+'])
            ->group(function (): void {
                Route::put('/modifier', [LogicielsController::class, 'update'])->name('update');
                Route::patch('/archiver', [LogicielsController::class, 'archive'])->name('archive');

                // Restauration, remplacement et suppression portent sur un élément
                // archivé : la résolution du modèle doit inclure la corbeille.
                Route::patch('/restaurer', [LogicielsController::class, 'restore'])->name('restore')->withTrashed();
                Route::get('/remplacer', [LogicielsController::class, 'replaceForm'])->name('replace')->withTrashed();
                Route::delete('/supprimer', [LogicielsController::class, 'destroy'])->name('destroy')->withTrashed();
            });
    });

// Modèles de postes (legacy t14_poste_modele / modele_poste.php)
Route::prefix('modeles-postes')
    ->name('modeles-postes.')
    ->group(function (): void {
        Route::get('/', [ModelesPostesController::class, 'list'])->name('list');
        Route::get('/archives', [ModelesPostesController::class, 'archives'])->name('archives');

        // Création et modification se font en modale depuis la liste : il n'y a
        // plus de route GET vers un formulaire dédié.
        Route::post('/ajouter', [ModelesPostesController::class, 'store'])->name('store');

        Route::prefix('/{modelePoste}')
            ->where(['modelePoste' => '[0-9]+'])
            ->group(function (): void {
                Route::put('/modifier', [ModelesPostesController::class, 'update'])->name('update');
                Route::patch('/archiver', [ModelesPostesController::class, 'archive'])->name('archive');

                // Restauration, remplacement et suppression portent sur un élément
                // archivé : la résolution du modèle doit inclure la corbeille.
                Route::patch('/restaurer', [ModelesPostesController::class, 'restore'])->name('restore')->withTrashed();
                Route::get('/remplacer', [ModelesPostesController::class, 'replaceForm'])->name('replace')->withTrashed();
                Route::delete('/supprimer', [ModelesPostesController::class, 'destroy'])->name('destroy')->withTrashed();
            });
    });

// Types de postes exigeant un écran (legacy type_poste_avec_ecran, sans interface)
Route::prefix('types-postes-avec-ecran')
    ->name('types-postes-avec-ecran.')
    ->group(function (): void {
        Route::get('/', [TypesPostesAvecEcranController::class, 'list'])->name('list');
        Route::post('/{typePoste}/ajouter', [TypesPostesAvecEcranController::class, 'store'])
            ->where(['typePoste' => '[0-9]+'])
            ->name('store');
        Route::delete('/{typePoste}/retirer', [TypesPostesAvecEcranController::class, 'destroy'])
            ->where(['typePoste' => '[0-9]+'])
            ->name('destroy');
    });

// Paramètres simples (legacy t00_liste / liste.php, éclatée en une table par
// famille) : marques, types de postes, états de tâche… Le segment d'URL est la
// valeur du cas de TypeParametreSimple, contrainte pour ne masquer aucune autre
// rubrique.
Route::prefix('{parametre}')
    ->whereIn('parametre', array_column(TypeParametreSimple::cases(), 'value'))
    ->name('parametres-simples.')
    ->group(function (): void {
        Route::get('/', [ParametresSimplesController::class, 'list'])->name('list');
        Route::get('/archives', [ParametresSimplesController::class, 'archives'])->name('archives');

        // Création et modification se font en modale depuis la liste.
        Route::post('/ajouter', [ParametresSimplesController::class, 'store'])->name('store');

        // Glisser-déposer de la liste.
        Route::patch('/trier', [ParametresSimplesController::class, 'sort'])->name('sort');

        Route::prefix('/{element}')
            ->where(['element' => '[0-9]+'])
            ->group(function (): void {
                Route::put('/modifier', [ParametresSimplesController::class, 'update'])->name('update');
                Route::patch('/archiver', [ParametresSimplesController::class, 'archive'])->name('archive');
                Route::patch('/restaurer', [ParametresSimplesController::class, 'restore'])->name('restore');
                Route::get('/remplacer', [ParametresSimplesController::class, 'replaceForm'])->name('replace');
                Route::delete('/supprimer', [ParametresSimplesController::class, 'destroy'])->name('destroy');
            });
    });
