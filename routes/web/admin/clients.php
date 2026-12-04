<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Clients\ClientsController;
use App\Http\Controllers\Admin\Clients\ClientsLogicielsController;
use App\Http\Controllers\Admin\Clients\ContratMaintenanceSyntheseController;
use App\Http\Controllers\Admin\Clients\ContratsMaintenanceController;
use App\Http\Controllers\Admin\Clients\DemandeInterventionFichiersController;
use App\Http\Controllers\Admin\Clients\DemandesInterventionsController;
use App\Http\Controllers\Admin\Clients\ElementsReseauController;
use App\Http\Controllers\Admin\Clients\ElementsTelecomController;
use App\Http\Controllers\Admin\Clients\ExportHeuresInterventionsController;
use App\Http\Controllers\Admin\Clients\ExportMensuelContratsMaintenanceController;
use App\Http\Controllers\Admin\Clients\ExportPostesTransversalController;
use App\Http\Controllers\Admin\Clients\ExportSituationContratsMaintenanceController;
use App\Http\Controllers\Admin\Clients\ExportTempsInterventionsController;
use App\Http\Controllers\Admin\Clients\FicheInterventionController;
use App\Http\Controllers\Admin\Clients\ImprimantesController;
use App\Http\Controllers\Admin\Clients\InterventionFichiersController;
use App\Http\Controllers\Admin\Clients\InterventionIntervenantsController;
use App\Http\Controllers\Admin\Clients\InterventionsController;
use App\Http\Controllers\Admin\Clients\JournalConnexionsController;
use App\Http\Controllers\Admin\Clients\ObjetsCompteRendusController;
use App\Http\Controllers\Admin\Clients\PostesCartesController;
use App\Http\Controllers\Admin\Clients\PostesClientsLogicielsController;
use App\Http\Controllers\Admin\Clients\PostesController;
use App\Http\Controllers\Admin\Clients\PostesEcransController;
use App\Http\Controllers\Admin\Clients\PostesImprimantesController;
use App\Http\Controllers\Admin\Clients\PostesPeripheriquesController;
use App\Http\Controllers\Admin\Clients\PostesProtocolesController;
use App\Http\Controllers\Admin\Clients\PostesUtilisateursController;
use App\Http\Controllers\Admin\Clients\ProcedureFichiersController;
use App\Http\Controllers\Admin\Clients\ProceduresController;
use App\Http\Controllers\Admin\Clients\RecherchePostesController;
use App\Http\Controllers\Admin\Clients\ServicesController;
use App\Http\Controllers\Admin\Clients\SitesController;
use App\Http\Controllers\Admin\Clients\TousContratsMaintenanceController;
use App\Http\Controllers\Admin\Clients\ToutesDemandesInterventionsController;
use App\Http\Controllers\Admin\Clients\UtilisateursController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Clients & annuaire
|--------------------------------------------------------------------------
|
| Écrans clients du legacy (`clt.php`, `clt_service.php`, `clt_utilisateur.php`, `clt_site_pop.php`).
| Accès : permission « manage clients » du groupe parent (le legacy n'avait aucune granularité).
| Pas de suppression (absente du legacy) : archivage via `archiver`/`restaurer` et écran `archives`.
| Voir doc/analyse-metier/02-client-annuaire.md côté gestion-de-parc.
|
*/

Route::get('/', [ClientsController::class, 'list'])->name('list');

Route::get('/archives', [ClientsController::class, 'archives'])->name('archives');

// Écrans transverses à tous les clients (donc hors du préfixe `{client}`), mais
// bien dans ce domaine et sous sa permission `manage clients`.

// Journal des connexions à l'extranet client (legacy `suivi_clients_csv.php`).
Route::prefix('journal-connexions')
    ->name('journal-connexions.')
    ->group(function (): void {
        Route::get('/', [JournalConnexionsController::class, 'list'])->name('list');
        Route::get('/export', [JournalConnexionsController::class, 'export'])->name('export');
    });

// Export tableur des temps d'intervention, tous clients (legacy `export_temps_csv.php`) : une ligne par intervenant
// et par compte-rendu, plus une ligne « Trajet » par intervention concernée.
Route::get('/export-temps-interventions', ExportTempsInterventionsController::class)
    ->name('export-temps-interventions');

// Export tableur de la situation des contrats de maintenance à la date du jour (legacy `suivi_cm_a_la_date_du_jour.php`) :
// une ligne par contrat, hors « hors CM ». Sans critère : contrôleur invocable.
Route::get('/export-situation-contrats-maintenance', ExportSituationContratsMaintenanceController::class)
    ->name('export-situation-contrats-maintenance');

// Export tableur mensuel des contrats de maintenance (legacy `suivi_cm_csv.php`) : échéances de facturation, alertes
// et surplus horaire du mois. Transverse, donc hors du préfixe `{client}`.
Route::get('/export-mensuel-contrats-maintenance/generer', [ExportMensuelContratsMaintenanceController::class, 'export'])
    ->name('export-mensuel-contrats-maintenance.generer');

// Export tableur de tout le parc de postes (legacy `export_postes_csv.php`) : ancienneté, compatibilité Windows 11,
// contrats en cours. Sans critère : contrôleur invocable.
Route::get('/export-postes-transversal', ExportPostesTransversalController::class)
    ->name('export-postes-transversal');

// Recherche transversale de postes (legacy `recherche.php`) : 7 critères (utilisateur, imprimante, processeur, service,
// logiciel, système, poste actif). Rattachée à aucun client.
Route::get('/recherche-postes', [RecherchePostesController::class, 'list'])
    ->name('recherche-postes');

// Demandes d'intervention de tous les clients, avec archivage (routes imbriquées `admin.clients.demandes-interventions.archive|restore`).
Route::prefix('toutes-les-demandes-interventions')
    ->name('toutes-demandes-interventions.')
    ->group(function (): void {
        Route::get('/', [ToutesDemandesInterventionsController::class, 'list'])->name('list');
        Route::get('/archives', [ToutesDemandesInterventionsController::class, 'archives'])->name('archives');
    });

// Contrats de maintenance tous clients (menu) : même base que la liste d'un client, avec colonne et filtre « client ».
// Ajout et édition restent propres à un client (routes imbriquées).
Route::get('/tous-les-contrats-maintenance', [TousContratsMaintenanceController::class, 'list'])
    ->name('tous-contrats-maintenance.list');

Route::prefix('/{client}')
    ->where(['client' => '[0-9]+'])
    ->group(function (): void {
        Route::get('/modifier', [ClientsController::class, 'edit'])->name('edit');
        Route::put('/modifier', [ClientsController::class, 'update'])->name('update');
        Route::patch('/archiver', [ClientsController::class, 'archive'])->name('archive');

        // La restauration porte sur un client archivé : la résolution du modèle
        // doit inclure la corbeille.
        Route::patch('/restaurer', [ClientsController::class, 'restore'])->name('restore')->withTrashed();

        // Sous-ressources résolues via le client parent (scopeBindings) : un id d'un autre client donne un 404.

        // Services internes (legacy t12_service / clt_service.php)
        Route::prefix('services')
            ->name('services.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ServicesController::class, 'list'])->name('list');
                Route::get('/archives', [ServicesController::class, 'archives'])->name('archives');

                Route::post('/ajouter', [ServicesController::class, 'store'])->name('store');

                Route::prefix('/{service}')
                    ->where(['service' => '[0-9]+'])
                    ->group(function (): void {
                        Route::put('/modifier', [ServicesController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ServicesController::class, 'archive'])->name('archive');

                        // La restauration porte sur un service archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ServicesController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Sites / établissements (legacy t17_site / clt_site_pop.php)
        Route::prefix('sites')
            ->name('sites.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [SitesController::class, 'list'])->name('list');
                Route::get('/archives', [SitesController::class, 'archives'])->name('archives');

                Route::post('/ajouter', [SitesController::class, 'store'])->name('store');

                Route::prefix('/{site}')
                    ->where(['site' => '[0-9]+'])
                    ->group(function (): void {
                        Route::put('/modifier', [SitesController::class, 'update'])->name('update');
                        Route::patch('/archiver', [SitesController::class, 'archive'])->name('archive');

                        // La restauration porte sur un site archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [SitesController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Annuaire des utilisateurs (legacy t02_utilisateur / clt_utilisateur.php)
        Route::prefix('utilisateurs')
            ->name('utilisateurs.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [UtilisateursController::class, 'list'])->name('list');
                Route::get('/archives', [UtilisateursController::class, 'archives'])->name('archives');

                Route::get('/ajouter', [UtilisateursController::class, 'create'])->name('create');
                Route::post('/ajouter', [UtilisateursController::class, 'store'])->name('store');

                Route::prefix('/{utilisateur}')
                    ->where(['utilisateur' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [UtilisateursController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [UtilisateursController::class, 'update'])->name('update');
                        Route::patch('/archiver', [UtilisateursController::class, 'archive'])->name('archive');

                        // La restauration porte sur un utilisateur archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [UtilisateursController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Postes informatiques (legacy t03_poste / clt_poste_lst.php,
        // clt_poste_frm.php et les sept popups de composants)
        Route::prefix('postes')
            ->name('postes.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [PostesController::class, 'list'])->name('list');
                Route::get('/archives', [PostesController::class, 'archives'])->name('archives');

                // Export tableur de la liste courante (legacy clt_poste_extraction_csv.php) : critères via les paramètres de recherche
                // de la liste, jamais une requête SQL transmise par le navigateur.
                Route::get('/export', [PostesController::class, 'export'])->name('export');

                Route::get('/ajouter', [PostesController::class, 'create'])->name('create');
                Route::post('/ajouter', [PostesController::class, 'store'])->name('store');

                Route::prefix('/{poste}')
                    ->where(['poste' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [PostesController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [PostesController::class, 'update'])->name('update');
                        Route::patch('/archiver', [PostesController::class, 'archive'])->name('archive');

                        // La restauration porte sur un poste archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [PostesController::class, 'restore'])->name('restore')->withTrashed();

                        // Composants rattachés : cases à cocher de la fiche poste, une synchronisation chacun (legacy : une popup par type).
                        Route::put('/ecrans', [PostesEcransController::class, 'update'])->name('ecrans.update');
                        Route::put('/cartes', [PostesCartesController::class, 'update'])->name('cartes.update');
                        Route::put('/peripheriques', [PostesPeripheriquesController::class, 'update'])->name('peripheriques.update');
                        Route::put('/utilisateurs', [PostesUtilisateursController::class, 'update'])->name('utilisateurs.update');
                        Route::put('/imprimantes', [PostesImprimantesController::class, 'update'])->name('imprimantes.update');
                        Route::put('/logiciels', [PostesClientsLogicielsController::class, 'update'])->name('logiciels.update');

                        // Configurations réseau : vraies lignes de paramétrage, avec
                        // leurs propres écrans de saisie (legacy clt_poste_protocole_frm.php)
                        Route::prefix('protocoles')
                            ->name('protocoles.')
                            ->group(function (): void {
                                Route::get('/ajouter', [PostesProtocolesController::class, 'create'])->name('create');
                                Route::post('/ajouter', [PostesProtocolesController::class, 'store'])->name('store');

                                Route::prefix('/{protocole}')
                                    ->where(['protocole' => '[0-9]+'])
                                    ->group(function (): void {
                                        Route::get('/modifier', [PostesProtocolesController::class, 'edit'])->name('edit');
                                        Route::put('/modifier', [PostesProtocolesController::class, 'update'])->name('update');
                                        Route::delete('/supprimer', [PostesProtocolesController::class, 'destroy'])->name('destroy');
                                    });
                            });
                    });
            });

        // Licences logicielles du client (legacy t01_08_client_logiciel / clt_logiciel.php), pas le catalogue global (référentiel sous Paramètres).
        //
        // Paramètre `{logiciel}` (et non `{client_logiciel}`) : scopeBindings résout via `Client::logiciels()` sans surcharge de
        // childRouteBindingRelationshipName(). Le modèle lié reste ClientLogiciel (type-hint du contrôleur).
        Route::prefix('logiciels')
            ->name('logiciels.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ClientsLogicielsController::class, 'list'])->name('list');
                Route::get('/archives', [ClientsLogicielsController::class, 'archives'])->name('archives');

                Route::post('/ajouter', [ClientsLogicielsController::class, 'store'])->name('store');

                Route::prefix('/{logiciel}')
                    ->where(['logiciel' => '[0-9]+'])
                    ->group(function (): void {
                        Route::put('/modifier', [ClientsLogicielsController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ClientsLogicielsController::class, 'archive'])->name('archive');

                        // La restauration porte sur une licence archivée : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ClientsLogicielsController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Procédures documentaires du client (legacy t16_procedure / procedure.php) et leurs fichiers joints.
        //
        // Ni activation/désactivation ni suppression de procédure (absentes du legacy) : seuls les fichiers joints se suppriment.
        Route::prefix('procedures')
            ->name('procedures.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ProceduresController::class, 'list'])->name('list');

                Route::post('/ajouter', [ProceduresController::class, 'store'])->name('store');

                Route::prefix('/{procedure}')
                    ->where(['procedure' => '[0-9]+'])
                    ->group(function (): void {
                        // Fichiers joints (legacy t16_01_fichiers_joints / procedure_fichier_pop.php et procedure_fichier_telechargement.php) :
                        // media Spatie, pas une ressource métier (ni liste dédiée ni policy propre). `{media}` est résolu comme un modèle
                        // Eloquent et contraint par scopeBindings à la relation `media` de la procédure.
                        Route::prefix('fichiers')
                            ->name('fichiers.')
                            ->group(function (): void {
                                Route::prefix('/{media}')
                                    ->where(['media' => '[0-9]+'])
                                    ->group(function (): void {
                                        Route::get('/telecharger', [ProcedureFichiersController::class, 'download'])->name('download');
                                    });
                            });
                    });
            });

        // Demandes d'intervention du client, dites « tâches » dans le legacy (t95_demande_intervention / clt_tache.php),
        // leurs fichiers joints et leurs comptes-rendus.
        //
        // Ni activation/désactivation (cycle de vie via `etat_id`) ni suppression (jamais dans le legacy) : seuls les fichiers
        // joints se suppriment. Paramètre `{demande}` (URL déjà imbriquée sur 3 niveaux) : correspondance avec la relation
        // `demandesInterventions` via Client::childRouteBindingRelationshipName().
        Route::prefix('demandes-interventions')
            ->name('demandes-interventions.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [DemandesInterventionsController::class, 'list'])->name('list');
                Route::get('/archives', [DemandesInterventionsController::class, 'archives'])->name('archives');

                Route::prefix('/{demande}')
                    ->where(['demande' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [DemandesInterventionsController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [DemandesInterventionsController::class, 'update'])->name('update');
                        Route::patch('/archiver', [DemandesInterventionsController::class, 'archive'])->name('archive');

                        // La restauration porte sur une demande archivée : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [DemandesInterventionsController::class, 'restore'])->name('restore')->withTrashed();

                        // Sorties de la fiche : impression HTML et PDF (legacy clt_tache_print_html.php, clt_tache_pdf.php), pour la demande
                        // entière ou, plus bas, pour un seul compte-rendu. L'envoi par e-mail (clt_tache_mail.php) passe par la modale
                        // App\Livewire\EnvoiFicheInterventionModal, sans route.
                        Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                        Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');

                        // Fichiers joints de la demande (legacy t95_01_fichiers_joints / clt_tache_fichier_pop.php) : ajout, modification
                        // et suppression dans l'espace « Suivi » (App\Livewire\SuiviDemandeModal) ; seul le téléchargement a une route.
                        Route::get('/fichiers/{media}/telecharger', [DemandeInterventionFichiersController::class, 'download'])
                            ->where(['media' => '[0-9]+'])
                            ->name('fichiers.download');

                        // Comptes-rendus d'intervention (legacy t96_intervention, bloc « compte-rendu » de clt_tache.php) et leurs fichiers
                        // joints (t96_01_fichiers_joints) : troisième niveau d'imbrication, comme poste → protocoles.
                        Route::prefix('interventions')
                            ->name('interventions.')
                            ->group(function (): void {
                                Route::get('/', [InterventionsController::class, 'list'])->name('list');

                                Route::prefix('/{intervention}')
                                    ->where(['intervention' => '[0-9]+'])
                                    ->group(function (): void {
                                        Route::get('/modifier', [InterventionsController::class, 'edit'])->name('edit');
                                        Route::put('/modifier', [InterventionsController::class, 'update'])->name('update');

                                        // Fiche limitée à ce compte-rendu (legacy : `id_intervention` passé à clt_tache_pdf.php / clt_tache_mail.php).
                                        Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                                        Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');

                                        Route::prefix('fichiers')
                                            ->name('fichiers.')
                                            ->group(function (): void {
                                                Route::post('/', [InterventionFichiersController::class, 'store'])->name('store');

                                                Route::prefix('/{media}')
                                                    ->where(['media' => '[0-9]+'])
                                                    ->group(function (): void {
                                                        Route::put('/', [InterventionFichiersController::class, 'update'])->name('update');
                                                        Route::delete('/', [InterventionFichiersController::class, 'destroy'])->name('destroy');
                                                        Route::get('/telecharger', [InterventionFichiersController::class, 'download'])->name('download');
                                                    });
                                            });

                                        // Temps par intervenant (legacy t97_intervenant_tache) : rouvert le 2026-09-23 avec l'import du personnel AXN dans `users`.
                                        // `{intervenant}` se résout via `Intervention::intervenants()`, sans surcharge de binding.
                                        Route::prefix('intervenants')
                                            ->name('intervenants.')
                                            ->scopeBindings()
                                            ->group(function (): void {
                                                Route::post('/', [InterventionIntervenantsController::class, 'store'])->name('store');

                                                Route::prefix('/{intervenant}')
                                                    ->where(['intervenant' => '[0-9]+'])
                                                    ->group(function (): void {
                                                        Route::put('/', [InterventionIntervenantsController::class, 'update'])->name('update');
                                                        Route::delete('/', [InterventionIntervenantsController::class, 'destroy'])->name('destroy');
                                                    });
                                            });
                                    });
                            });
                    });
            });

        // Référentiel client des objets de compte-rendu (legacy t19_objets_compte_rendu / clt_objets_compte_rendu.php).
        //
        // Pas de suppression : le legacy ne propose que création, modification et archivage, et la FK RESTRICT de `interventions` l'interdit.
        Route::prefix('objets-compte-rendu')
            ->name('objets-compte-rendu.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ObjetsCompteRendusController::class, 'list'])->name('list');
                Route::get('/archives', [ObjetsCompteRendusController::class, 'archives'])->name('archives');

                Route::get('/ajouter', [ObjetsCompteRendusController::class, 'create'])->name('create');
                Route::post('/ajouter', [ObjetsCompteRendusController::class, 'store'])->name('store');

                Route::prefix('/{objet_compte_rendu}')
                    ->where(['objet_compte_rendu' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ObjetsCompteRendusController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ObjetsCompteRendusController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ObjetsCompteRendusController::class, 'archive'])->name('archive');

                        // La restauration porte sur un objet archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ObjetsCompteRendusController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Contrats de maintenance du client (legacy t90_contrat_maintenance / contrat_maintenance.php).
        //
        // Ni activation/désactivation ni suppression (absentes du legacy) : fin de vie via `etat_id`
        // (référentiel `etat_contrat_maintenance`) et la date de fin. Paramètre `{contrat}` (URL déjà longue) : relation
        // `contratsMaintenance` via Client::childRouteBindingRelationshipName().
        //
        // Le suivi mensuel du solde est en lecture seule sur la fiche et ne recalcule rien (le legacy réécrivait tout
        // l'historique à la consultation) : seul le POST `solde.recalculer` recalcule.
        Route::prefix('contrats-maintenance')
            ->name('contrats-maintenance.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ContratsMaintenanceController::class, 'list'])->name('list');

                // Export des heures d'intervention du client (legacy `export_heures_client.php` pour les filtres,
                // `export_heures_client.xls.php` pour la génération) : filtre principal = contrat de maintenance, d'où l'écran ici
                // et non sous les demandes. Il porte sur tous les contrats du client, donc hors du préfixe `{contrat}`.
                Route::get('/export-heures/generer', [ExportHeuresInterventionsController::class, 'export'])->name('export-heures.export');

                Route::prefix('/{contrat}')
                    ->where(['contrat' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ContratsMaintenanceController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ContratsMaintenanceController::class, 'update'])->name('update');

                        Route::post('/solde/recalculer', [ContratMaintenanceSyntheseController::class, 'recalculer'])->name('solde.recalculer');

                    });
            });

        // Imprimantes installées chez le client (legacy t10_imprimante /
        // clt_imprimante.php) — instances, pas le référentiel des modèles.
        Route::prefix('imprimantes')
            ->name('imprimantes.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ImprimantesController::class, 'list'])->name('list');
                Route::get('/archives', [ImprimantesController::class, 'archives'])->name('archives');

                Route::post('/ajouter', [ImprimantesController::class, 'store'])->name('store');

                Route::prefix('/{imprimante}')
                    ->where(['imprimante' => '[0-9]+'])
                    ->group(function (): void {
                        Route::put('/modifier', [ImprimantesController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ImprimantesController::class, 'archive'])->name('archive');

                        // La restauration porte sur une imprimante archivée : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ImprimantesController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Éléments réseau (legacy t15_element_reseau / clt_element_reseau.php)
        Route::prefix('elements-reseau')
            ->name('elements-reseau.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ElementsReseauController::class, 'list'])->name('list');
                Route::get('/archives', [ElementsReseauController::class, 'archives'])->name('archives');

                Route::post('/ajouter', [ElementsReseauController::class, 'store'])->name('store');

                Route::prefix('/{element_reseau}')
                    ->where(['element_reseau' => '[0-9]+'])
                    ->group(function (): void {
                        Route::put('/modifier', [ElementsReseauController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ElementsReseauController::class, 'archive'])->name('archive');

                        // La restauration porte sur un élément archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ElementsReseauController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Éléments télécom : saisis et affichés en tags dans l'onglet Parc de la
        // fiche client (pas de page dédiée). Ajout et suppression seulement.
        Route::prefix('elements-telecom')
            ->name('elements-telecom.')
            ->scopeBindings()
            ->group(function (): void {
                Route::post('/ajouter', [ElementsTelecomController::class, 'store'])->name('store');
                Route::delete('/{element_telecom}', [ElementsTelecomController::class, 'destroy'])
                    ->where(['element_telecom' => '[0-9]+'])
                    ->name('destroy');
            });
    });
