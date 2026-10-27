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
use App\Http\Controllers\Admin\Clients\UtilisateursController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Clients & annuaire
|--------------------------------------------------------------------------
|
| Transposition des écrans clients du legacy gestion-de-parc (`clt.php`,
| `clt_service.php`, `clt_utilisateur.php`, `clt_site_pop.php`), réservés en
| pratique aux intervenants AXN. L'accès repose sur la permission
| « manage clients » portée par le groupe parent : le legacy n'avait aucune
| granularité sur ce domaine, aucune n'est inventée.
|
| Aucune route de suppression : le legacy n'en a jamais proposé sur ces quatre
| entités, la dépréciation passe par l'archivage (soft delete) — routes
| `archiver`/`restaurer` et écran `archives`, comme sur le référentiel.
|
| Voir doc/analyse-metier/02-client-annuaire.md côté gestion-de-parc.
|
*/

Route::get('/', [ClientsController::class, 'list'])->name('list');

Route::get('/archives', [ClientsController::class, 'archives'])->name('archives');

Route::get('/ajouter', [ClientsController::class, 'create'])->name('create');
Route::post('/ajouter', [ClientsController::class, 'store'])->name('store');

// Écrans transverses à tous les clients (donc hors du préfixe `{client}`), mais
// bien dans ce domaine et sous sa permission `manage clients`.

// Journal des connexions à l'extranet client (legacy `suivi_clients_csv.php`).
Route::prefix('journal-connexions')
    ->name('journal-connexions.')
    ->group(function (): void {
        Route::get('/', [JournalConnexionsController::class, 'list'])->name('list');
        Route::get('/export', [JournalConnexionsController::class, 'export'])->name('export');
    });

// Export tableur des temps d'intervention, tous clients confondus
// (legacy `export_temps_csv.php`) : une ligne par intervenant et par
// compte-rendu, plus une ligne « Trajet » par intervention concernée.
Route::get('/export-temps-interventions', ExportTempsInterventionsController::class)
    ->name('export-temps-interventions');

// Export tableur de la situation de tous les contrats de maintenance à la date
// du jour (legacy `suivi_cm_a_la_date_du_jour.php`) : une ligne par contrat,
// hors contrat « hors CM ». Sans critère, d'où un contrôleur invocable.
Route::get('/export-situation-contrats-maintenance', ExportSituationContratsMaintenanceController::class)
    ->name('export-situation-contrats-maintenance');

// Export tableur mensuel détaillé des contrats de maintenance (legacy
// `suivi_cm_csv.php`) : échéances de facturation, alertes et surplus horaire du
// mois demandé. Transverse à tous les clients, d'où sa place ici et non sous le
// préfixe `{client}` — contrairement à l'export des heures d'intervention.
Route::get('/export-mensuel-contrats-maintenance', [ExportMensuelContratsMaintenanceController::class, 'form'])
    ->name('export-mensuel-contrats-maintenance');
Route::get('/export-mensuel-contrats-maintenance/generer', [ExportMensuelContratsMaintenanceController::class, 'export'])
    ->name('export-mensuel-contrats-maintenance.generer');

// Export tableur de tout le parc de postes, tous clients confondus (legacy
// `export_postes_csv.php`) : ancienneté, compatibilité Windows 11 et contrats de
// maintenance en cours du client. Sans critère, d'où un contrôleur invocable.
Route::get('/export-postes-transversal', ExportPostesTransversalController::class)
    ->name('export-postes-transversal');

// Recherche transversale de postes, tous clients confondus (legacy
// `recherche.php`) : 7 critères (utilisateur, imprimante, processeur, service,
// logiciel, système d'exploitation, poste actif). L'écran n'est rattaché à aucun
// client, contrairement à la fiche poste vers laquelle il renvoie.
Route::get('/recherche-postes', [RecherchePostesController::class, 'list'])
    ->name('recherche-postes');

Route::prefix('/{client}')
    ->where(['client' => '[0-9]+'])
    ->group(function (): void {
        Route::get('/modifier', [ClientsController::class, 'edit'])->name('edit');
        Route::put('/modifier', [ClientsController::class, 'update'])->name('update');
        Route::patch('/archiver', [ClientsController::class, 'archive'])->name('archive');

        // La restauration porte sur un client archivé : la résolution du modèle
        // doit inclure la corbeille.
        Route::patch('/restaurer', [ClientsController::class, 'restore'])->name('restore')->withTrashed();

        // Les sous-ressources sont résolues à travers le client parent
        // (scopeBindings) : un id qui n'appartient pas au client donne un 404,
        // pas la fiche d'un autre client.

        // Services internes (legacy t12_service / clt_service.php)
        Route::prefix('services')
            ->name('services.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ServicesController::class, 'list'])->name('list');
                Route::get('/archives', [ServicesController::class, 'archives'])->name('archives');

                Route::get('/ajouter', [ServicesController::class, 'create'])->name('create');
                Route::post('/ajouter', [ServicesController::class, 'store'])->name('store');

                Route::prefix('/{service}')
                    ->where(['service' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ServicesController::class, 'edit'])->name('edit');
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

                Route::get('/ajouter', [SitesController::class, 'create'])->name('create');
                Route::post('/ajouter', [SitesController::class, 'store'])->name('store');

                Route::prefix('/{site}')
                    ->where(['site' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [SitesController::class, 'edit'])->name('edit');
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

                // Export tableur de la liste courante (legacy
                // clt_poste_extraction_csv.php) : les critères passent par les
                // mêmes paramètres de recherche que la liste, jamais par une
                // requête SQL transmise par le navigateur.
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

                        // Composants rattachés : formulaires de cases à cocher de la
                        // fiche poste, chacun appliqué en une seule synchronisation
                        // (legacy : une popup par type de composant).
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

        // Licences logicielles du client (legacy t01_08_client_logiciel /
        // clt_logiciel.php) — pas le catalogue global des logiciels, qui est un
        // référentiel partagé sous Paramètres.
        //
        // Le paramètre de route est `{logiciel}` (et non `{client_logiciel}`) :
        // scopeBindings résout alors la sous-ressource via `Client::logiciels()`
        // sans surcharge de childRouteBindingRelationshipName(), et l'URL reste
        // cohérente avec son préfixe. Le modèle lié reste ClientLogiciel, fixé
        // par le type-hint du contrôleur.
        Route::prefix('logiciels')
            ->name('logiciels.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ClientsLogicielsController::class, 'list'])->name('list');
                Route::get('/archives', [ClientsLogicielsController::class, 'archives'])->name('archives');

                Route::get('/ajouter', [ClientsLogicielsController::class, 'create'])->name('create');
                Route::post('/ajouter', [ClientsLogicielsController::class, 'store'])->name('store');

                Route::prefix('/{logiciel}')
                    ->where(['logiciel' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ClientsLogicielsController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ClientsLogicielsController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ClientsLogicielsController::class, 'archive'])->name('archive');

                        // La restauration porte sur une licence archivée : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ClientsLogicielsController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Procédures documentaires du client (legacy t16_procedure /
        // procedure.php) et leurs fichiers joints.
        //
        // Ni activation/désactivation (le legacy n'a aucune notion d'actif sur
        // une procédure) ni suppression (aucun des 4 fichiers legacy du domaine
        // ne supprime une procédure) : seuls les fichiers joints se suppriment.
        Route::prefix('procedures')
            ->name('procedures.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ProceduresController::class, 'list'])->name('list');

                Route::get('/ajouter', [ProceduresController::class, 'create'])->name('create');
                Route::post('/ajouter', [ProceduresController::class, 'store'])->name('store');

                Route::prefix('/{procedure}')
                    ->where(['procedure' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ProceduresController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ProceduresController::class, 'update'])->name('update');

                        // Fichiers joints (legacy t16_01_fichiers_joints /
                        // procedure_fichier_pop.php et
                        // procedure_fichier_telechargement.php) : des media
                        // Spatie, pas une ressource métier autonome — d'où
                        // l'absence d'écran de liste dédié et de policy propre.
                        //
                        // `{media}` désigne un id de la table `media` : le
                        // binding implicite le résout comme n'importe quel
                        // modèle Eloquent, et scopeBindings le contraint à la
                        // relation `media` de la procédure parente.
                        Route::prefix('fichiers')
                            ->name('fichiers.')
                            ->group(function (): void {
                                Route::post('/', [ProcedureFichiersController::class, 'store'])->name('store');

                                Route::prefix('/{media}')
                                    ->where(['media' => '[0-9]+'])
                                    ->group(function (): void {
                                        Route::put('/', [ProcedureFichiersController::class, 'update'])->name('update');
                                        Route::delete('/', [ProcedureFichiersController::class, 'destroy'])->name('destroy');
                                        Route::get('/telecharger', [ProcedureFichiersController::class, 'download'])->name('download');
                                    });
                            });
                    });
            });

        // Demandes d'intervention du client, dites « tâches » côté legacy
        // (t95_demande_intervention / clt_tache.php), leurs fichiers joints et
        // leurs comptes-rendus d'intervention.
        //
        // Ni activation/désactivation (pas de notion d'actif : le cycle de vie
        // passe par `etat_id`) ni suppression (le legacy ne supprime jamais une
        // demande ni une intervention) : seuls les fichiers joints se suppriment.
        //
        // Le paramètre est `{demande}` et non `{demande_intervention}` : l'URL
        // est déjà imbriquée à trois niveaux, et la correspondance avec la
        // relation `demandesInterventions` est assurée par la surcharge de
        // Client::childRouteBindingRelationshipName().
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

                        // Sorties documentaires de la fiche : impression HTML,
                        // PDF et envoi par e-mail (legacy
                        // clt_tache_print_html.php, clt_tache_pdf.php et
                        // clt_tache_mail.php). Les quatre mêmes routes existent
                        // plus bas sous un compte-rendu précis : la fiche se
                        // sort pour la demande entière ou pour l'un seulement
                        // de ses comptes-rendus.
                        Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                        Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');
                        Route::get('/envoyer-par-mail', [FicheInterventionController::class, 'mailForm'])->name('envoi-mail');
                        Route::post('/envoyer-par-mail', [FicheInterventionController::class, 'sendMail'])->name('envoi-mail.send');

                        // Fichiers joints de la demande (legacy
                        // t95_01_fichiers_joints / clt_tache_fichier_pop.php).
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

                        // Comptes-rendus d'intervention de la demande (legacy
                        // t96_intervention, bloc « compte-rendu » de
                        // clt_tache.php) et leurs propres fichiers joints
                        // (t96_01_fichiers_joints) : troisième niveau
                        // d'imbrication, même patron que poste → protocoles.
                        Route::prefix('interventions')
                            ->name('interventions.')
                            ->group(function (): void {
                                Route::get('/', [InterventionsController::class, 'list'])->name('list');

                                Route::get('/ajouter', [InterventionsController::class, 'create'])->name('create');
                                Route::post('/ajouter', [InterventionsController::class, 'store'])->name('store');

                                Route::prefix('/{intervention}')
                                    ->where(['intervention' => '[0-9]+'])
                                    ->group(function (): void {
                                        Route::get('/modifier', [InterventionsController::class, 'edit'])->name('edit');
                                        Route::put('/modifier', [InterventionsController::class, 'update'])->name('update');

                                        // Fiche limitée à ce seul compte-rendu
                                        // (legacy : `id_intervention` passé à
                                        // clt_tache_pdf.php / clt_tache_mail.php).
                                        Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                                        Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');
                                        Route::get('/envoyer-par-mail', [FicheInterventionController::class, 'mailForm'])->name('envoi-mail');
                                        Route::post('/envoyer-par-mail', [FicheInterventionController::class, 'sendMail'])->name('envoi-mail.send');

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

                                        // Temps par intervenant (legacy t97_intervenant_tache) : rouvert
                                        // le 2026-09-23 avec l'import du personnel AXN dans `users`.
                                        // Le paramètre `{intervenant}` se résout via la relation
                                        // `Intervention::intervenants()`, sans surcharge de binding
                                        // nécessaire (pluriel identique par coïncidence).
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

        // Référentiel client des objets de compte-rendu
        // (legacy t19_objets_compte_rendu / clt_objets_compte_rendu.php).
        //
        // Pas de suppression : le legacy ne propose que la création, la
        // modification et l'archivage, et la FK RESTRICT posée par
        // `interventions` l'interdit de toute façon dès qu'un compte-rendu s'y
        // réfère.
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

        // Contrats de maintenance du client (legacy t90_contrat_maintenance /
        // contrat_maintenance.php).
        //
        // Ni activation/désactivation ni suppression : le legacy n'a ni l'une ni
        // l'autre sur un contrat, la fin de vie passe par `etat_id` (référentiel
        // `etat_contrat_maintenance`) et par la date de fin.
        //
        // Le paramètre est `{contrat}` et non `{contrat_maintenance}` : même
        // raison qu'en Phase 7 pour `{demande}` — l'URL est déjà longue, et la
        // correspondance avec la relation `contratsMaintenance` est assurée par
        // la surcharge de Client::childRouteBindingRelationshipName().
        //
        // La synthèse mensuelle est en lecture seule : elle affiche l'historique
        // de solde déjà persisté par le service de calcul, et ne déclenche aucun
        // recalcul — contrairement au legacy, où consulter un suivi réécrivait
        // tout l'historique du contrat.
        Route::prefix('contrats-maintenance')
            ->name('contrats-maintenance.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ContratsMaintenanceController::class, 'list'])->name('list');

                Route::get('/ajouter', [ContratsMaintenanceController::class, 'create'])->name('create');
                Route::post('/ajouter', [ContratsMaintenanceController::class, 'store'])->name('store');

                // Export des heures d'intervention du client (legacy
                // `export_heures_client.php` pour l'écran de filtres, et
                // `export_heures_client.xls.php` pour la génération) : le filtre
                // principal étant le contrat de maintenance, l'écran vit ici et
                // non sous les demandes d'intervention. Il porte sur tous les
                // contrats du client à la fois, donc hors du préfixe
                // `{contrat}`.
                Route::get('/export-heures', [ExportHeuresInterventionsController::class, 'form'])->name('export-heures');
                Route::get('/export-heures/generer', [ExportHeuresInterventionsController::class, 'export'])->name('export-heures.export');

                Route::prefix('/{contrat}')
                    ->where(['contrat' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ContratsMaintenanceController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ContratsMaintenanceController::class, 'update'])->name('update');

                        Route::get('/synthese', [ContratMaintenanceSyntheseController::class, 'show'])->name('synthese');
                        Route::post('/synthese/recalculer', [ContratMaintenanceSyntheseController::class, 'recalculer'])->name('synthese.recalculer');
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

                Route::get('/ajouter', [ImprimantesController::class, 'create'])->name('create');
                Route::post('/ajouter', [ImprimantesController::class, 'store'])->name('store');

                Route::prefix('/{imprimante}')
                    ->where(['imprimante' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ImprimantesController::class, 'edit'])->name('edit');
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

                Route::get('/ajouter', [ElementsReseauController::class, 'create'])->name('create');
                Route::post('/ajouter', [ElementsReseauController::class, 'store'])->name('store');

                Route::prefix('/{element_reseau}')
                    ->where(['element_reseau' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ElementsReseauController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ElementsReseauController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ElementsReseauController::class, 'archive'])->name('archive');

                        // La restauration porte sur un élément archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ElementsReseauController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });

        // Éléments télécom (legacy elements_telecom / clt_element_telecom.php)
        Route::prefix('elements-telecom')
            ->name('elements-telecom.')
            ->scopeBindings()
            ->group(function (): void {
                Route::get('/', [ElementsTelecomController::class, 'list'])->name('list');
                Route::get('/archives', [ElementsTelecomController::class, 'archives'])->name('archives');

                Route::get('/ajouter', [ElementsTelecomController::class, 'create'])->name('create');
                Route::post('/ajouter', [ElementsTelecomController::class, 'store'])->name('store');

                Route::prefix('/{element_telecom}')
                    ->where(['element_telecom' => '[0-9]+'])
                    ->group(function (): void {
                        Route::get('/modifier', [ElementsTelecomController::class, 'edit'])->name('edit');
                        Route::put('/modifier', [ElementsTelecomController::class, 'update'])->name('update');
                        Route::patch('/archiver', [ElementsTelecomController::class, 'archive'])->name('archive');

                        // La restauration porte sur un élément archivé : la
                        // résolution du modèle doit inclure la corbeille.
                        Route::patch('/restaurer', [ElementsTelecomController::class, 'restore'])->name('restore')->withTrashed();
                    });
            });
    });
