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
| Écrans self-service du client, servis sous le garde `client` (legacy
| `clt_tache.php` et consorts vus depuis un compte client, niveau 4
| « Utilisateur-Client »).
|
| Deux différences structurantes avec les routes du back-office
| (routes/web/admin/clients.php), dont ce fichier reprend par ailleurs
| l'imbrication demande → fichiers / comptes-rendus → fichiers :
|
|  1. **Aucun paramètre `{client}`.** Le client est celui du garde, jamais une
|     portion d'URL : il n'existe aucune façon d'exprimer une ressource
|     appartenant à un autre client. `{demande}` est donc résolue par binding
|     implicite classique, l'appartenance étant vérifiée par
|     DemandeInterventionPolicy (via `Gate::forUser()` dans les contrôleurs).
|
|  2. **Pas d'envoi de la fiche par e-mail.** L'envoi reste une action AXN
|     (l'expéditeur est l'intervenant, les destinataires sont les utilisateurs
|     du client, modale App\Livewire\EnvoiFicheInterventionModal côté admin) :
|     le FicheInterventionController du portail n'a que `show` et `pdf`.
|
| `scopeBindings()` contraint les sous-ressources à leur parente : `{intervention}`
| est résolue dans `demande->interventions()`, `{media}` dans `demande->media()`
| ou `intervention->media()`. Aucun `childRouteBindingRelationshipName()` n'est
| nécessaire ici — contrairement au back-office, où `{demande}` devait être
| rattachée à `Client::demandesInterventions()` —, les noms de paramètres
| correspondant déjà aux relations attendues par Laravel.
|
*/

Route::middleware('guest:client')->group(function (): void {
    Route::get('connexion', [LoginController::class, 'create'])->name('login');
    Route::post('connexion', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('axn-auth-client')->group(function (): void {
    Route::post('deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Demandes d'intervention du client connecté, dites « tâches » côté legacy
    // (t95_demande_intervention / clt_tache.php).
    //
    // Ni suppression ni activation/désactivation, comme côté AXN : le cycle de
    // vie d'une demande passe par son état, et le legacy n'en supprime jamais.
    // Seuls les fichiers joints de la demande se suppriment.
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

                    // Workflow de validation de l'administrateur client (legacy
                    // `validation_adm_client`), propre au portail : ces deux
                    // actions n'ont pas d'équivalent dans le back-office, où la
                    // colonne n'est qu'une case du formulaire général.
                    //
                    // Elles ne sont pas gardées par la policy mais par le
                    // contrôleur : elles dépendent du profil porté par la
                    // session (administrateur client) et de `clients.est_complexe`,
                    // deux informations qu'une policy liée au modèle ne reçoit pas.
                    Route::post('/valider', [DemandesInterventionsController::class, 'valider'])->name('valider');
                    Route::post('/refuser', [DemandesInterventionsController::class, 'refuser'])->name('refuser');

                    // Sorties documentaires de la fiche : impression HTML et PDF
                    // (legacy clt_tache_print_html.php et clt_tache_pdf.php).
                    // Les deux mêmes routes existent plus bas sous un
                    // compte-rendu précis : la fiche se sort pour la demande
                    // entière ou pour l'un seulement de ses comptes-rendus.
                    Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                    Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');

                    // Fichiers joints de la demande (legacy
                    // t95_01_fichiers_joints / clt_tache_fichier_pop.php) :
                    // des media Spatie, pas une ressource métier autonome.
                    // Le client les dépose, les renomme et les supprime — ce
                    // sont ses propres pièces jointes.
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

                    // Comptes-rendus d'intervention de la demande
                    // (t96_intervention) : **lecture seule**. Le legacy
                    // réservait déjà leur saisie aux intervenants AXN, et
                    // InterventionPolicy répond `false` à `create`/`update`
                    // pour un client — d'où l'absence de `ajouter`/`modifier`
                    // ici, contrairement au back-office.
                    Route::prefix('interventions')
                        ->name('interventions.')
                        ->group(function (): void {
                            Route::get('/', [InterventionsController::class, 'list'])->name('list');

                            Route::prefix('/{intervention}')
                                ->where(['intervention' => '[0-9]+'])
                                ->group(function (): void {
                                    Route::get('/', [InterventionsController::class, 'show'])->name('show');

                                    // Fiche limitée à ce seul compte-rendu
                                    // (legacy : `id_intervention` passé à
                                    // clt_tache_pdf.php).
                                    Route::get('/fiche', [FicheInterventionController::class, 'show'])->name('fiche');
                                    Route::get('/fiche.pdf', [FicheInterventionController::class, 'pdf'])->name('fiche.pdf');

                                    // Téléchargement seul : un compte-rendu est
                                    // un document produit par AXN, le client ne
                                    // dépose rien dessus.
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

    // Postes du client connecté (legacy t03_poste / clt_poste_lst.php et
    // clt_poste_frm.php vus depuis un compte client).
    //
    // Consultation seule, à une exception près : `PUT /{poste}/details`
    // n'enregistre que le champ « Détails / Chronologie » (`notes`), seul champ
    // que le legacy laissait saisir à un administrateur client. Pas de
    // `ajouter`/`copier` (clt_copy_poste_frm.php est niveau 1 dans le legacy), pas
    // d'archivage, pas d'écran « archives », et aucune route d'association de
    // composants (écrans, cartes, périphériques, protocoles, logiciels,
    // utilisateurs) : la fiche les affiche en lecture seule.
    //
    // `modifier` est nommé `show` et non `edit` : l'écran est une fiche de
    // consultation, la modification n'y est qu'un encart.
    // Pas de `scopeBindings()` ici, contrairement aux demandes d'intervention :
    // ces deux groupes n'ont aucune sous-ressource à contraindre à sa parente,
    // l'isolation multi-client étant assurée par les policies.
    Route::prefix('postes')
        ->name('postes.')
        ->group(function (): void {
            Route::get('/', [PostesController::class, 'list'])->name('list');

            // Export tableur de la liste courante (legacy
            // clt_poste_extraction_csv.php) : réservé à l'administrateur client,
            // comme le lien du legacy (`if ($Log_ClientADM != 0)`). Les critères
            // passent par les mêmes paramètres de recherche que la liste, jamais
            // par une requête SQL transmise par le navigateur.
            Route::get('/export', [PostesController::class, 'export'])->name('export');

            Route::prefix('/{poste}')
                ->where(['poste' => '[0-9]+'])
                ->group(function (): void {
                    Route::get('/', [PostesController::class, 'show'])->name('show');
                    Route::put('/details', [PostesController::class, 'update'])->name('update');
                });
        });

    // Imprimantes du client connecté (legacy t10_imprimante /
    // clt_imprimante.php) — instances, pas le référentiel des modèles.
    //
    // Lecture seule intégrale, administrateur client compris : le legacy
    // verrouillait tous les champs de cet écran hors profil AXN.
    Route::prefix('imprimantes')
        ->name('imprimantes.')
        ->group(function (): void {
            Route::get('/', [ImprimantesController::class, 'list'])->name('list');

            Route::get('/{imprimante}', [ImprimantesController::class, 'show'])
                ->where(['imprimante' => '[0-9]+'])
                ->name('show');
        });

    // Éléments réseau du client connecté (legacy t15_element_reseau /
    // clt_element_reseau.php) — switches, routeurs, bornes…
    //
    // Lecture seule intégrale, administrateur client compris : contrairement au
    // poste (dont le champ « Détails / Chronologie » restait saisissable), le
    // legacy réserve l'édition de cet écran au profil AXN. Aucune route d'écriture
    // n'existe donc ici, pas plus que d'archivage ou d'écran « archives ».
    //
    // La bascule « Afficher / Masquer les caractéristiques » de la liste (legacy
    // `?liste_masque`) n'est pas une route : c'est un paramètre de requête
    // (`?caracteristiques=visible`) relu par le contrôleur.
    Route::prefix('elements-reseau')
        ->name('elements-reseau.')
        ->group(function (): void {
            Route::get('/', [ElementsReseauController::class, 'list'])->name('list');

            Route::get('/{element_reseau}', [ElementsReseauController::class, 'show'])
                ->where(['element_reseau' => '[0-9]+'])
                ->name('show');
        });

    // Éléments télécom du client connecté (legacy elements_telecom /
    // clt_element_telecom.php) — lignes, standards, abonnements…
    //
    // Mêmes règles que les éléments réseau : lecture seule intégrale, aucune route
    // d'écriture. Le modèle ne porte qu'un libellé.
    Route::prefix('elements-telecom')
        ->name('elements-telecom.')
        ->group(function (): void {
            Route::get('/', [ElementsTelecomController::class, 'list'])->name('list');

            Route::get('/{element_telecom}', [ElementsTelecomController::class, 'show'])
                ->where(['element_telecom' => '[0-9]+'])
                ->name('show');
        });

    // Procédures documentaires du client connecté (legacy t16_procedure /
    // procedure.php).
    //
    // Écran le plus ouvert du portail : `$permissions['procedure'] = 4` côté
    // legacy, soit le niveau le moins privilégié — tout compte client y a droit,
    // y compris l'utilisateur simple d'un client « complexe » que les écrans de
    // parc (niveau 3) écartent. Aucune condition de profil ici, donc.
    //
    // Lecture seule intégrale : le legacy réservait la saisie (titre,
    // description, case « visible client ») et la gestion des fichiers joints au
    // profil AXN. Aucune route d'écriture n'existe donc — ni création, ni
    // modification, ni dépôt ou suppression de fichier.
    //
    // Double filtre de visibilité : la liste ne montre que les procédures
    // `visible_client = true` (ProceduresListing) et la fiche exige la même
    // chose (ProcedurePolicy::view). Le legacy ne l'exigeait que sur la liste,
    // laissant l'accès direct par identifiant ouvrir une procédure non publiée —
    // bug corrigé, cf. le docblock de la policy.
    //
    // `scopeBindings()` contraint `{media}` à sa procédure parente, comme sur les
    // fichiers joints des demandes d'intervention.
    // Contrats de maintenance du client connecté (legacy t90_contrat_maintenance
    // / tache_lst.php) — suivi mensuel du solde.
    //
    // Lecture seule stricte, administrateur client compris : `tache_lst.php` pose
    // `disabled` sur ses trois seuls champs saisissables (excédent facturé, case
    // « excédent validé », commentaire d'excédent) dès que le compte connecté est
    // un compte client hors profil AXN, sans exception, et ne rend le bouton
    // d'enregistrement que pour un profil AXN. Aucune route d'écriture donc, et
    // pas de « Recalculer » : le recalcul du solde est gardé par `update`, réservé
    // à AXN (Admin\Clients\ContratMaintenanceSyntheseController).
    //
    // `list` n'a pas d'équivalent legacy — `tache_lst.php` est atteint avec un
    // `id_cm` déjà connu, depuis un lien externe hors périmètre self-service. La
    // liste est ajoutée pour rendre la fiche atteignable depuis le portail et
    // rester homogène avec les autres domaines (toujours un couple liste+fiche).
    //
    // Le détail des interventions d'un mois n'est pas une route : c'est un
    // paramètre de requête `?mois=AAAA-MM` relu par `show`, là où le legacy le
    // chargeait en AJAX (le portail n'a aucun JavaScript applicatif).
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

                    // Téléchargement seul : les fichiers joints d'une procédure
                    // sont produits par AXN, le client ne dépose rien dessus
                    // (legacy procedure_fichier_telechargement.php).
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
