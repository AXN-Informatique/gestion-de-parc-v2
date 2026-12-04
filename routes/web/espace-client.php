<?php

declare(strict_types=1);

use App\Http\Controllers\EspaceClient\ContratsMaintenanceController;
use App\Http\Controllers\EspaceClient\DashboardController;
use App\Http\Controllers\EspaceClient\DemandeInterventionFichiersController;
use App\Http\Controllers\EspaceClient\DemandesInterventionsController;
use App\Http\Controllers\EspaceClient\ElementsReseauController;
use App\Http\Controllers\EspaceClient\ElementsTelecomController;
use App\Http\Controllers\EspaceClient\FicheInterventionController;
use App\Http\Controllers\EspaceClient\ImprimantesController;
use App\Http\Controllers\EspaceClient\InterventionFichiersController;
use App\Http\Controllers\EspaceClient\InterventionsController;
use App\Http\Controllers\EspaceClient\LoginController;
use App\Http\Controllers\EspaceClient\PostesController;
use App\Http\Controllers\EspaceClient\ProcedureFichiersController;
use App\Http\Controllers\EspaceClient\ProceduresController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portail client (espace-client)
|--------------------------------------------------------------------------
|
| Écrans self-service sous le garde `client` (legacy `clt_tache.php` et consorts, niveau 4 « Utilisateur-Client »).
| Reprend l'imbrication demande → fichiers / comptes-rendus → fichiers de routes/web/admin/clients.php, avec deux différences :
|
|  1. Aucun paramètre `{client}` : le client est celui du garde, jamais une portion d'URL. `{demande}` est résolue par
|     binding implicite, l'appartenance vérifiée par DemandeInterventionPolicy (`Gate::forUser()` dans les contrôleurs).
|  2. Pas d'envoi de la fiche par e-mail (action AXN, modale App\Livewire\EnvoiFicheInterventionModal) :
|     FicheInterventionController n'a que `show` et `pdf`.
|
| `scopeBindings()` contraint `{intervention}` à `demande->interventions()` et `{media}` à `demande->media()` ou
| `intervention->media()` ; aucun `childRouteBindingRelationshipName()` nécessaire (noms de paramètres = relations).
|
*/

Route::middleware('guest:client')->group(function (): void {
    Route::get('connexion', [LoginController::class, 'create'])->name('login');
    Route::post('connexion', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('axn-auth-client')->group(function (): void {
    Route::post('deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Demandes d'intervention du client connecté, dites « tâches » dans le legacy (t95_demande_intervention / clt_tache.php).
    //
    // Ni suppression ni activation/désactivation, comme côté AXN : le cycle de vie passe par l'état. Seuls les fichiers joints se suppriment.
    Route::prefix('demandes-interventions')
        ->name('demandes-interventions.')
        ->scopeBindings()
        ->group(function (): void {
            Route::get('/', [DemandesInterventionsController::class, 'list'])->name('list');

            Route::get('/ajouter', [DemandesInterventionsController::class, 'create'])->name('create');
            Route::post('/ajouter', [DemandesInterventionsController::class, 'store'])->name('store');

            Route::prefix('/{demande}')
                ->where(['demande' => '[0-9]+'])
                ->group(function (): void {
                    Route::get('/modifier', [DemandesInterventionsController::class, 'edit'])->name('edit');
                    Route::put('/modifier', [DemandesInterventionsController::class, 'update'])->name('update');

                    // Workflow de validation de l'administrateur client (legacy `validation_adm_client`), propre au portail.
                    // Gardé par le contrôleur et non par la policy : il dépend du profil en session et de `clients.est_complexe`,
                    // que la policy liée au modèle ne reçoit pas.
                    Route::post('/valider', [DemandesInterventionsController::class, 'valider'])->name('valider');
                    Route::post('/refuser', [DemandesInterventionsController::class, 'refuser'])->name('refuser');

                    // Sorties de la fiche : impression HTML et PDF (legacy clt_tache_print_html.php, clt_tache_pdf.php), pour la demande
                    // entière ou un seul compte-rendu (routes plus bas).
                    Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                    Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');

                    // Fichiers joints de la demande (legacy t95_01_fichiers_joints / clt_tache_fichier_pop.php) : media Spatie que le
                    // client dépose, renomme et supprime (ses propres pièces).
                    Route::prefix('fichiers')
                        ->name('fichiers.')
                        ->group(function (): void {
                            Route::post('/', [DemandeInterventionFichiersController::class, 'store'])->name('store');

                            Route::prefix('/{media}')
                                ->where(['media' => '[0-9]+'])
                                ->group(function (): void {
                                    Route::put('/', [DemandeInterventionFichiersController::class, 'update'])->name('update');
                                    Route::delete('/', [DemandeInterventionFichiersController::class, 'destroy'])->name('destroy');
                                    Route::get('/telecharger', [DemandeInterventionFichiersController::class, 'download'])->name('download');
                                });
                        });

                    // Comptes-rendus d'intervention (t96_intervention) : lecture seule. Le legacy réservait leur saisie à AXN et
                    // InterventionPolicy répond `false` à `create`/`update` pour un client : pas de `ajouter`/`modifier`.
                    Route::prefix('interventions')
                        ->name('interventions.')
                        ->group(function (): void {
                            Route::get('/', [InterventionsController::class, 'list'])->name('list');

                            Route::prefix('/{intervention}')
                                ->where(['intervention' => '[0-9]+'])
                                ->group(function (): void {
                                    Route::get('/', [InterventionsController::class, 'show'])->name('show');

                                    // Fiche limitée à ce compte-rendu (legacy : `id_intervention` passé à clt_tache_pdf.php).
                                    Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                                    Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');

                                    // Téléchargement seul : un compte-rendu est un document produit par AXN.
                                    Route::prefix('fichiers')
                                        ->name('fichiers.')
                                        ->group(function (): void {
                                            Route::get('/{media}/telecharger', [InterventionFichiersController::class, 'download'])
                                                ->where(['media' => '[0-9]+'])
                                                ->name('download');
                                        });
                                });
                        });
                });
        });

    // Postes du client connecté (legacy t03_poste / clt_poste_lst.php et clt_poste_frm.php vus d'un compte client).
    //
    // Consultation seule, sauf `PUT /{poste}/details` qui n'enregistre que « Détails / Chronologie » (`notes`), seul champ
    // saisissable par un administrateur client dans le legacy. Pas de `ajouter`/`copier` (clt_copy_poste_frm.php est
    // niveau 1), d'archivage, d'écran « archives » ni d'association de composants : la fiche les affiche en lecture seule.
    //
    // `modifier` est nommé `show` (fiche de consultation). Pas de `scopeBindings()` : aucune sous-ressource à contraindre,
    // l'isolation multi-client est assurée par les policies.
    Route::prefix('postes')
        ->name('postes.')
        ->group(function (): void {
            Route::get('/', [PostesController::class, 'list'])->name('list');

            // Export tableur de la liste courante (legacy clt_poste_extraction_csv.php) : réservé à l'administrateur client
            // (`if ($Log_ClientADM != 0)`). Critères via les paramètres de recherche, jamais une requête SQL du navigateur.
            Route::get('/export', [PostesController::class, 'export'])->name('export');

            Route::prefix('/{poste}')
                ->where(['poste' => '[0-9]+'])
                ->group(function (): void {
                    Route::get('/', [PostesController::class, 'show'])->name('show');
                    Route::put('/details', [PostesController::class, 'update'])->name('update');
                });
        });

    // Imprimantes du client connecté (legacy t10_imprimante / clt_imprimante.php), instances et non référentiel des modèles.
    //
    // Lecture seule intégrale, administrateur client compris : le legacy verrouillait tous les champs hors profil AXN.
    Route::prefix('imprimantes')
        ->name('imprimantes.')
        ->group(function (): void {
            Route::get('/', [ImprimantesController::class, 'list'])->name('list');

            Route::get('/{imprimante}', [ImprimantesController::class, 'show'])
                ->where(['imprimante' => '[0-9]+'])
                ->name('show');
        });

    // Éléments réseau du client connecté (legacy t15_element_reseau / clt_element_reseau.php) : switches, routeurs, bornes…
    //
    // Lecture seule intégrale, administrateur client compris (le legacy réserve l'édition à AXN) : ni route d'écriture, ni archivage.
    // La bascule « Afficher / Masquer les caractéristiques » (legacy `?liste_masque`) est un paramètre de requête
    // (`?caracteristiques=visible`) relu par le contrôleur, pas une route.
    Route::prefix('elements-reseau')
        ->name('elements-reseau.')
        ->group(function (): void {
            Route::get('/', [ElementsReseauController::class, 'list'])->name('list');

            Route::get('/{element_reseau}', [ElementsReseauController::class, 'show'])
                ->where(['element_reseau' => '[0-9]+'])
                ->name('show');
        });

    // Éléments télécom du client connecté (legacy elements_telecom / clt_element_telecom.php) : lignes, standards, abonnements…
    //
    // Mêmes règles que les éléments réseau : lecture seule intégrale, aucune route d'écriture.
    Route::prefix('elements-telecom')
        ->name('elements-telecom.')
        ->group(function (): void {
            Route::get('/', [ElementsTelecomController::class, 'list'])->name('list');

            Route::get('/{element_telecom}', [ElementsTelecomController::class, 'show'])
                ->where(['element_telecom' => '[0-9]+'])
                ->name('show');
        });

    // Procédures documentaires du client connecté (legacy t16_procedure / procedure.php).
    //
    // Écran le plus ouvert du portail (`$permissions['procedure'] = 4` dans le legacy) : tout compte client y a droit,
    // y compris l'utilisateur simple d'un client « complexe » écarté des écrans de parc (niveau 3). Aucune condition de profil.
    // Lecture seule intégrale : le legacy réservait saisie et fichiers joints à AXN, donc aucune route d'écriture.
    //
    // Double filtre de visibilité : la liste ne montre que `visible_client = true` (ProceduresListing) et la fiche l'exige
    // aussi (ProcedurePolicy::view). Le legacy ne filtrait que la liste (accès direct possible) : bug corrigé.
    // `scopeBindings()` contraint `{media}` à sa procédure.
    // Contrats de maintenance du client connecté (legacy t90_contrat_maintenance / tache_lst.php) : suivi mensuel du solde.
    //
    // Lecture seule stricte, administrateur client compris : `tache_lst.php` désactive ses trois champs saisissables
    // (excédent facturé, « excédent validé », commentaire) pour tout compte client et n'affiche l'enregistrement qu'à AXN.
    // Pas de « Recalculer » : gardé par `update`, réservé à AXN (Admin\Clients\ContratMaintenanceSyntheseController).
    //
    // `list` n'a pas d'équivalent legacy (`tache_lst.php` reçoit un `id_cm` d'un lien externe) : ajoutée pour rendre la
    // fiche atteignable et homogène (liste + fiche). Le détail d'un mois est un paramètre `?mois=AAAA-MM` relu par `show`
    // (le legacy le chargeait en AJAX, le portail n'a pas de JS applicatif).
    Route::prefix('contrats-maintenance')
        ->name('contrats-maintenance.')
        ->group(function (): void {
            Route::get('/', [ContratsMaintenanceController::class, 'list'])->name('list');

            Route::get('/{contrat_maintenance}', [ContratsMaintenanceController::class, 'show'])
                ->where(['contrat_maintenance' => '[0-9]+'])
                ->name('show');
        });

    Route::prefix('procedures')
        ->name('procedures.')
        ->scopeBindings()
        ->group(function (): void {
            Route::get('/', [ProceduresController::class, 'list'])->name('list');

            Route::prefix('/{procedure}')
                ->where(['procedure' => '[0-9]+'])
                ->group(function (): void {
                    Route::get('/', [ProceduresController::class, 'show'])->name('show');

                    // Téléchargement seul : fichiers produits par AXN (legacy procedure_fichier_telechargement.php).
                    Route::prefix('fichiers')
                        ->name('fichiers.')
                        ->group(function (): void {
                            Route::get('/{media}/telecharger', [ProcedureFichiersController::class, 'download'])
                                ->where(['media' => '[0-9]+'])
                                ->name('download');
                        });
                });
        });
});
