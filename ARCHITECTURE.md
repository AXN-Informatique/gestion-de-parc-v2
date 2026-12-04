# Analyse Architecture & Code - Laravel 13 AXN

> **IMPORTANT**: Ce fichier doit être lu conjointement avec `CLAUDE.md` qui contient les commandes pratiques et workflows quotidiens.
> Ces deux fichiers doivent être maintenus à jour lors de chaque modification significative de l'architecture.

**Date de création**: 2025-10-10
**Dernière mise à jour**: 2026-10-28
**Version**: 0.1.0-dev
**Framework**: Laravel 13.7
**PHP**: 8.4

## Changelog
- **2026-12-02 (fiche contrat en onglets, suivi du solde intégré)** : La page « Suivi du solde » (`contrats-maintenance/{contrat}/synthese`, vue `synthese.blade.php`, fil d’Ariane) est supprimée : jauge + historique mensuel **complet** (plus de limite à 12 mois) s’affichent dans l’onglet « Suivi du solde » de la fiche de modification (`partials/suivi-solde.blade.php`). La fiche est découpée en onglets Alpine (le plugin Tab de Bootstrap n’est pas chargé) : Identification, Forfait et facturation, Solde et dépassement, Envoi du suivi, + Sites couverts et Suivi du solde en modification ; onglet initial = premier champ en erreur, sinon ancre `#onglet-…`, sinon le premier. `ContratMaintenanceSyntheseController` ne garde que `recalculer()` (route `solde.recalculer`, retour sur `#onglet-suivi-solde`) ; son formulaire est hors du formulaire principal, le bouton s’y rattache par l’attribut `form` (corrige aussi le `<form>` dans un `.btn-group` qui cassait le groupe de boutons). Barre d’enregistrement masquée sur l’onglet en lecture seule. Bouton « Suivi du solde » retiré de la liste des contrats.
- **2026-10-28 (thèmes utilisateur)** : Chaque utilisateur du back-office choisit son thème d'interface (Horizon par défaut, Ardoise, Papier, Nuit, Contraste, Prune) dans l'onglet « Apparence » du profil. Couleurs, polices, rayons et ombres d'Horizon passés en variables CSS `--hz-*` (une seule feuille, `resources/sass/admin/horizon/_themes.scss`), colonne `users.admin_theme`, enum `App\Enums\AdminTheme`, layout `sb-admin::layout` surchargé pour poser `data-theme` sur `<html>`. Rendu Horizon vérifié identique à l'ancien CSS (captures de référence). Voir section Thèmes utilisateur (back-office).
- **2026-12-02 (mots de passe extranet consultables)** : Les mots de passe extranet des clients (`clients.mot_de_passe`, `mot_de_passe_administrateur`) passent du cast `hashed` (bcrypt) au cast `encrypted` (chiffrement réversible par `APP_KEY`, comme le legacy, l’annuaire `utilisateurs` et `AccessManager` dans Savane) pour que le support puisse les relire et les communiquer. Colonnes passées en `text` (la charge chiffrée dépasse 255 caractères) ; `LoginRequest` compare la valeur déchiffrée par `hash_equals()` au lieu de `Hash::check()`. Affichage réservé à la nouvelle permission `view client passwords` (attribuée au rôle admin) : onglet « Accès extranet » (valeur en texte masquée comme ses voisines de liste, `.fv-secret`, avec boutons discrets afficher/copier) et pré-remplissage du formulaire de modification (bouton afficher en addon `button.input-group-text`, `horizon/components/_forms.scss`) ; bascule afficher/masquer générique `[data-secret-toggle]` dans `resources/js/admin/setup/secret-toggle.js` (FontAwesome en mode SVG : l'icône est remplacée, pas re-classée) ; sans la permission, la valeur n’atteint jamais le HTML. `ImportClients` convertit aussi ces mots de passe ISO-8859-1 → UTF-8. Compromis accepté : une fuite de la base et de `APP_KEY` expose ces mots de passe (les comptes AXN de `users` restent en bcrypt).
- **2026-12-02 (nouvelle demande d’intervention en modale)** : L’écran d’ajout d’une demande devient la modale Livewire `App\Livewire\AjoutDemandeInterventionModal` (événement `ouvrir-ajout-demande`), montée sur la fiche client, la liste des demandes du client et la fiche d’une demande. Règles, libellés et messages partagés avec la modification (`DemandeInterventionRequest::regles()` / `libelles()` / `messagesPersonnalises()`), listes de saisie dans `App\Services\DemandesInterventions\ListesDemandeIntervention` (aussi utilisées par l’écran de modification). Valeurs par défaut du legacy conservées (« Mineur », date du jour), numéro de ticket attribué à l’enregistrement ; pas de bloc « Validation client » à la création. Le choix du matériel bascule côté Alpine entre les quatre listes d’éléments et vide l’élément choisi. Routes `create`/`store`, actions, vue et fil d’Ariane supprimés.
- **2026-12-02 (modification d’une procédure en modale)** : L’écran « Modifier une procédure » devient la modale Livewire `App\Livewire\ModificationProcedureModal` (coquille `components/modale-livewire`, événement `modifier-procedure` avec `id` : la procédure est chargée avant l’affichage), montée sur la liste des procédures du client. Champs et règles de `ProcedureRequest`, `date_revision` remise au jour à chaque enregistrement, puis retour à la liste. Fichiers joints gérés dans la même modale (`WithFileUploads`, ajout / renommage / remplacement / suppression immédiats, toast, rechargement de la liste à la fermeture). Après une création, la liste rouvre la modale sur la nouvelle procédure (flash `procedure-a-modifier`). Routes `procedures.edit`/`update` et `procedures.fichiers.store`/`update`/`destroy`, vue `edit.blade.php`, `ProcedureFichierRequest` et fil d’Ariane supprimés ; seul le téléchargement garde sa route.
- **2026-12-02 (ajout d’un contrat de maintenance en modale)** : L’écran « Ajouter un contrat de maintenance » devient la modale Livewire `App\Livewire\AjoutContratMaintenanceModal` (événement `ouvrir-ajout-contrat`), montée sur la liste des contrats du client et sur la fiche d’un contrat (« Nouveau contrat »). Règles, libellés et recomposition des durées partagés avec la modification : `ContratMaintenanceRequest::regles()`, `::libelles()`, `::minutesDepuisHeuresMinutes()`. `<x-duree-input>` accepte une prop `modele` (liaison `wire:model` à `{modele}_h` / `{modele}_m`). Après l’ajout, redirection vers la fiche du contrat, où se rattachent les sites. Routes `contrats-maintenance.create`/`store`, actions du contrôleur, vue `create.blade.php`, fil d’Ariane et branches « création » de `partials/form.blade.php` supprimés.
- **2026-12-02 (ajout d’un client en modale)** : L’écran « Ajouter un client » devient la modale Livewire `App\Livewire\AjoutClientModal` (coquille `components/modale-livewire`, événement `ouvrir-ajout-client`), montée sur la liste des clients et sur la fiche client. Règles et libellés partagés avec la modification via `ClientRequest::regles()` / `libelles()`. Les champs du compte administrateur n’apparaissent qu’en mode « Administrateur + Utilisateur » ; date de création fixée au jour de l’insertion ; redirection vers la fiche du nouveau client. Routes `admin.clients.create`/`store`, actions du contrôleur, vue `create.blade.php` et fil d’Ariane supprimés.
- **2026-12-01 (espace « Suivi »)** : Sur la fiche d’une demande, les blocs « Comptes-rendus d’intervention » et « Fichiers joints à la demande » laissent place à une carte « Suivi » (`partials/suivi.blade.php`) et à un espace de travail `App\Livewire\SuiviDemandeModal` (modale XL, événement `ouvrir-suivi` avec `onglet` et `ajout`) : à gauche, onglets Comptes-rendus / Fichiers, filtre et accordéon (un seul élément déplié) ; à droite, un volet ajout / modification. Comptes-rendus : règles `InterventionRequest`, champs dans le partiel commun `livewire/partials/champs-compte-rendu.blade.php` (aussi utilisé par `AjoutCompteRenduModal`, qui reste sur la liste et la fiche d’un compte-rendu). Fichiers joints : `WithFileUploads`, mêmes règles et même logique de remplacement que l’ancien contrôleur ; routes store/update/destroy, `DemandeInterventionFichierRequest` et partiels `interventions`/`fichiers` supprimés, seul le téléchargement garde sa route. Après un enregistrement, toast SweetAlert2 et rechargement de la fiche à la fermeture. Styles : `horizon/components/_suivi.scss`.
- **2026-12-01 (ajout de compte-rendu)** : L’ajout d’un compte-rendu d’intervention passe d’un écran dédié (routes `interventions.create`/`.store`, vue `create`, fil d’Ariane, supprimés) à une modale `App\Livewire\AjoutCompteRenduModal`, ouverte par l’événement `ouvrir-ajout-compte-rendu` depuis la fiche demande, la liste des comptes-rendus et la fiche d’un compte-rendu ; après l’ajout, redirection vers la fiche du nouveau compte-rendu (intervenants, fichiers). Règles et normalisation partagées avec la modification : `InterventionRequest::regles()`, `::normaliser()`, `::libelles()` ; listes de saisie dans `App\Services\Interventions\ListesCompteRendu`. Les modales Livewire partagent la coquille Alpine `<x-modale-livewire>` (`resources/views/components/modale-livewire.blade.php`) ; leurs listes Virtual Select passent par `virtualSelect.lier($refs.liste, $wire, 'propriete')` dans un conteneur `wire:ignore`.
- **2026-12-03 (listes déroulantes : Tom Select)** : Virtual Select et select2 sont remplacés par Tom Select (`tom-select`, thème Bootstrap 5 du plugin importé dans `admin/app.scss`, couleurs reprises en tokens dans `horizon/components/_tom-select.scss`). Initialisation globale de tous les `<select>` du back-office par `resources/js/admin/setup/tom-select.js` (à l’exécution du bundle, puis après chaque échange Livewire) ; API `window.tomSelect` : `initialiser()`, `transformer()`, `lier()`, `basculerClasse()`. Le `<select>` d’origine reste dans le DOM (masqué) : `name`, `value`, `selectedOptions`, `onchange`, `data-*` et la soumission fonctionnent comme en natif ; instance sur `select.tomselect`. Les classes du `<select>` sont copiées sur l’habillage à l’initialisation seulement : `basculerClasse()` pour `is-invalid`/`d-none` ensuite. Recherche au-delà de 8 options (toujours en multiple) ; option vide sélectionnable ; saisie libre par `data-tom-select-create` ; dans un `.input-group`, le `<select>` masqué passe dans l’habillage (soudure Bootstrap). Liste rattachée au `<body>`, sauf dans une modale. Listes des composants Livewire : composant Blade `<x-liste-livewire model="…">` (`wire:ignore` + `tomSelect.lier()`). Exclusion par `data-tom-select="off"`, réservée (test `tests/Unit/TomSelectTest.php`) à la recherche d’adresse BAN (Tom Select à chargement distant, `address/autocompletion.js`), au sélecteur à étiquettes de la fiche poste (`tag-picker.js`), aux critères de l’export heures client (listes natives pilotées par `exports.js`) et au composant `<x-liste-livewire>`. L’espace client garde ses selects natifs. Barre de debug Laravel exclue.
- **2026-12-01 (listes déroulantes, remplacé le 2026-12-03 par Tom Select)** : Toutes les listes déroulantes du back-office passent par Virtual Select (`virtual-select-plugin`), appliqué globalement par `resources/js/admin/setup/virtual-select.js` (à l’exécution du bundle, puis après chaque échange Livewire) et habillé comme un `.form-select` Bootstrap dans `horizon/components/_virtual-select.scss` (variables CSS du thème, tailles `-sm`/`-lg`, `is-invalid`, focus Horizon). Le plugin remplace le `<select>` par une `<div>` : le script y reporte `onchange`, `data-*`, `title`, `aria-*` ; la valeur part par un champ caché de même `name` ; l’API JS passe par `enable()`/`disable()`/`reset()`/`setValue()`/`getDisplayValue()`. Liste rattachée au `<body>`, sauf dans une modale (piège à focus). Exclusion par `data-virtual-select="off"`, réservée (test `tests/Unit/VirtualSelectTest.php`) à la recherche d’adresse BAN, restée sur select2 pour sa recherche distante, et à la liste de la modale Livewire d’envoi, transformée par Alpine (`wire:ignore` + `$wire.set`). select2 reste installé mais n’est plus initialisé globalement. L’espace client garde ses selects natifs (layout sans JavaScript applicatif). Barre de debug Laravel exclue.
- **2026-12-01 (envoi de la fiche)** : L’envoi de la fiche d’intervention par e-mail passe d’un écran dédié (routes `envoi-mail`, `FicheInterventionController::mailForm/sendMail`, `EnvoiFicheInterventionRequest`, supprimés) à une modale `App\Livewire\EnvoiFicheInterventionModal`, ouverte depuis la fiche de la demande ou du compte-rendu par l’événement navigateur `ouvrir-envoi-fiche`. Alpine pilote l’affichage (Échap, clic hors de la boîte, `x-trap` pour le focus et le défilement) ; la visibilité du voile et de la modale passe par `x-bind:style` et non `x-show` sur un style écrit en dur, que le morphing Livewire réinitialise. Logique d’envoi (destinataires, objet, pièces jointes, PDF, trace `date_envoi_mail`) dans `App\Services\Interventions\EnvoiFicheParEmail`. Après envoi, la page est rechargée (message flash, mention « Envoi au client » à jour).
- **2026-12-01 (fiche d’intervention)** : Fiche d’intervention (HTML et PDF, admin, espace client, e-mail) passée à l’identité AXN, contenu et libellés inchangés : bandeau bleu `#008ab3` avec logo blanc (dérivé de `public/images/logo.svg`), liseré orange `#f48120`, police Figtree auto-hébergée (`resources/fonts/figtree`, TTF car dompdf n’accepte pas le WOFF2 ; cache des métriques dans `storage/fonts`). Rendu PDF centralisé dans `App\Services\Interventions\PdfFicheIntervention`, qui pose la numérotation « page / total » sur le canevas (le `counter(pages)` CSS affichait « 1/0 »). Contraintes dompdf rappelées dans le gabarit : tableaux plutôt que flexbox, graisses normal/bold seulement, règles `@media screen` appliquées au PDF (réservées à l’affichage navigateur via `$pourPdf`).
- **2026-12-01** : Éclatement de la table générique `listes` (legacy `t00_liste`) en 14 tables de paramètres simples (`marques`, `types_postes`, `systemes_exploitation`, `etats_taches`…), une par famille, décrites par l'enum `App\Enums\TypeParametreSimple` (désignation, rubrique de menu, modèle, table, famille legacy, colonnes référençantes) et la classe abstraite `App\Models\ParametreSimple` (14 sous-classes). Un seul écran générique (`ParametresSimplesController`, routes `admin.parameters.referentiel.parametres-simples.*` sous `referentiel-parc/{parametre}`) ; menu Paramètres groupé en 4 rubriques (Matériel, Logiciels, Contrats, Interventions). Ordre réglé par glisser-déposer (option « sortable » du thème `sb-admin-parameter-modal` du générateur de CRUD : SortableJS, `PATCH …/trier`, liste non paginée, poignée masquée pendant une recherche) ; plus de champ `ordre` ni `code` dans le formulaire. Ids repartis de 1 par table à la reprise des données : `legacy_id` garde l'ancien `id_liste` et les imports rattachent les fiches via `App\Console\Concerns\RattacheParametresSimples`. Pas d'unicité sur le libellé (doublons legacy, `MGE` ×9). Migration `2026_12_01_100000_split_listes_into_parametres_simples_tables` (aucune copie de données : reprise complète par les imports). Ordre de reprise constaté : `contrats-maintenance:import` doit passer avant `interventions:import` (clé `interventions.contrat_maintenance_id`). Dernière étape de la reprise : `parametres-simples:dedoublonner` (service `App\Services\Parametres\DedoublonnageParametresSimples`, option `--simulation`) fusionne les 57 libellés saisis plusieurs fois dans le legacy (même libellé aux majuscules, accents et espaces près) et 15 fautes de frappe recensées dans `DedoublonnageParametresSimples::CORRECTIONS` (`Lexmarrk` → `Lexmark`…) : copie conservée = libellé correct, puis active, puis la plus utilisée, puis la plus ancienne ; fiches rattachées, unicités de `types_postes_avec_ecran`, `postes_protocoles` et `modeles_postes` respectées (modèle en collision fusionné), ordre renuméroté.
- **2026-10-27 (fiche client)** : Page `admin/clients/{client}/modifier` refaite d'après la maquette retenue (sommaire vertical à onglets, colonne de contexte collante, formulaire dans un tiroir d'édition) ; échafaudage des 5 maquettes de la fiche client retiré (`MaquettesFicheClientController`, routes locales `maquettes.fiche-client.*`, vues `admin/maquettes/`, SASS `horizon/maquettes/`). Voir section Thème Horizon (back-office), § Fiche client.
- **2026-10-27** : Thème Horizon intégré au back-office (branche `refonte-visuel`) ; échafaudage des maquettes retiré (`MaquettesController`, routes `maquettes.*` locales, layout `admin-maquette`, vues `admin/maquettes/`). Voir section Thème Horizon (back-office).
- **2026-09-23 (suite)** : Dernier écran de la maquette « Console Parc AXN » resté en suspens — suivi du solde d'un contrat de maintenance (`admin/clients/{client}/contrats-maintenance/{contrat}/synthese`). La liste de définitions dense est remplacée par un gros chiffre + une jauge Bootstrap native (`.progress`), calculés à partir du seul mois le plus récent de `historiques_solde_contrat_maintenance` (jamais recalculés à la volée, cf. `CalculSyntheseContratMaintenance`) : `solde_debut_minutes` = budget du mois, `a_reporter_minutes` = solde restant. Rouge si `a_reporter_minutes` négatif (dépassement), pourcentage volontairement à 0 si le budget du mois est lui-même négatif ou nul (pas de division par une base négative). Détails secondaires (période, forfait, plafond…) redescendus en liste compacte sous la jauge. 3 tests Pest (`AdminContratMaintenanceSyntheseTest`) couvrant le cas normal, le dépassement et l'état vide (aucun mois calculé). Nettoyage : `<x-admin.filtre-statut>` (composant du 2026-09-18, filtre `actif`/`inactif`/`tous`) supprimé — le remplacement du booléen `actif` par l'archivage (`deleted_at`) sur clients/imprimantes/logiciels pendant le regroupement des migrations a rendu le composant orphelin (0 référence), chaque écran ayant depuis son propre filtre rapide adapté à son modèle métier (échéance de contrat, anomalies de licence…).
- **2026-09-23** : Regroupement des migrations applicatives — la v2 repart d'une base vierge, l'historique incrémental des phases n'a plus lieu d'être. 59 fichiers `2026_09_*` ramenés à 9, par domaine : `create_referentiels_parc_tables`, `create_clients_tables`, `create_materiel_clients_tables`, `create_postes_tables`, `create_procedures_table`, `create_contrats_maintenance_tables`, `create_interventions_tables`, `add_gestion_parc_columns_to_packages_tables` (`users.legacy_intervenant_id`, `authentication_logs.identifiant_connexion`), `insert_gestion_parc_permissions`. Intégrés directement dans les `create` : l'archivage `deleted_at` (ex-`replace_actif_with_soft_deletes_on_*`), `demandes_interventions.validee_par_administrateur` nullable, la FK `interventions.contrat_maintenance_id` (`contrats_maintenance` désormais créée avant `interventions`). Supprimée car sans objet sur base vierge : `2026_09_23_100000_remove_editorial_pages_and_front_modules`. Schéma final vérifié identique (dump `mysqldump --no-data` avant/après). Migrations socle `2015_06_18_*` et `2025_10_10_*` inchangées. Toute base existante doit être recréée (`migrate:fresh`).
- **2026-09-23** : Suppression du front public hérité du starter — l'application n'est plus qu'une administration (`/admin`) et un espace client (`/espace-client`). Packages retirés : `axn/laravel-editorial-pages` (module `/admin/pages`, routes `pages.*`, catch-all `/{page}`), `axn/laravel-menus`, `axn/laravel-seo-meta-fields`, `spatie/laravel-tags`, `axn/laravel-contact-form` (+ `spatie/laravel-honeypot`, `POST /contact`, `ContactController`, `App\Mail\ContactForm`), `axn/laravel-email-recipients-management`, `spatie/laravel-sitemap` (`GenerateSitemap`), `stevebauman/purify` (helper `clean()`, `PurifyHtml5Definition`) et leurs transitifs `has-links` / `has-youtube-videos`. Supprimés aussi : `HomeController` (la route `/` nommée `home` redirige vers `admin.dashboard` ; nom conservé car utilisé par `axn/laravel-users-access` et `axn/laravel-sb-admin`), `/accueil`, controllers `Pages\*` et `Admin\Pages\*`, `TestController` et routes dev `test` / `theme-preview` / `fonts-preview` (+ `resources/views/kitchen`), layout `layouts/app` et ses partials, vues `pages/` et `partials/`, SCSS/JS front (splide, tarteaucitron, fslightbox…), helpers `icon()` / `*SrcsetAttr()`, configs `pages` / `seo-meta-fields` / `contact-form` / `email-recipients` / `purify`, serveurs Glide `pages-*`, rôle « referenceur ». Les pages d'erreur publiques 401/402/403/404/419/429 étendent `layouts.errors.minimal` (section optionnelle `link`, clé `errors.back_home`). Nettoyage base : migration `2026_09_23_100000_remove_editorial_pages_and_front_modules` (drop `pages`, `page_contents`, `menus`, `links`, `youtube_videos`, `tags`, `taggables`, `email_recipient_*` ; retrait des permissions pages/menus/SEO/destinataires e-mail/actualités) ; migrations historiques `2024_09_05_*`, `2015_06_18_*_create_tag_tables` et `2026_08_11_*_remove_actualites` supprimées. Restent : Glide (`images`, `avatars`), Leaflet (réglages coordonnées), MediaLibrary, search-helpers. Voir sections Structure des Controllers, Modèles et Relations, Helpers, Routing.
- **2026-09-18** : Refonte ergonomique complète de l'admin « Gestion de parc » (proposition validée dans l'artefact « Console Parc AXN »), 6 phases : (1) filtre de statut toujours visible sur la liste clients (composant `<x-admin.filtre-statut>`) ; (2) fiche client regroupée par volume réel, domaines vides repliés ; (3) pattern « tiroir de prévisualisation » Livewire (`App\Livewire\ClientDomainDrawer`) pour éviter la redirection systématique vers les sous-listes (Postes, Imprimantes) ; (4) liste Imprimantes alignée sur le même langage visuel (cellule composée, champs absents explicites) ; (5) détection de non-conformité des licences logicielles (`ClientLogiciel::scopeEnDepassement()`/`scopeJamaisInstallees()`), synthèse et filtre « anomalies », clé de licence masquée par défaut (permission `view license keys`) ; (6) 3 indicateurs tous-clients sur le tableau de bord (demandes sans état, contrats à renouveler, licences en dépassement), réservés à qui a `manage clients`. Voir section Services et Logique Métier §§ Tiroir de prévisualisation et Conformité des licences logicielles. Complété ensuite par : `select2` sur les filtres de référentiel de la recherche avancée Postes (Processeur : 400+ entrées, jusque-là un `<select>` natif imparcourable) et un 4ᵉ indicateur dashboard, `Poste::scopeGarantieBientotExpiree()` (postes actifs dont la garantie — `date_achat` + `duree_garantie_mois` — expire dans les 30 prochains jours ; volontairement borné à l'échéance à venir, pas aux garanties déjà expirées de longue date qui concernent la majorité d'un parc ancien et ne sont pas une alerte). 49 tests Pest au total, toutes les listes vérifiées sur données réelles (client 66 : 46 postes, 390 demandes, 19 licences) et en navigateur réel (Playwright).
- **2026-08-11** : Référentiel « gestion de parc » (phase 1 de la reprise de l'application legacy `gestion-de-parc`) — 9 tables de référentiel (`listes`, `processeurs`, `cartes`, `logiciels`, `ecrans`, `modeles_imprimantes`, `peripheriques`, `modeles_postes`, `types_postes_avec_ecran`), l'enum `App\Enums\FamilleListe`, le modèle abstrait `App\Models\ModeleReferentiel`, 9 Policies, le service `App\Services\Parametres\RemplacementReferentielService` et l'administration des rubriques Listes / Processeurs / Modèles de postes / Types de postes avec écran sous `admin/parametres/referentiel-parc`. Le paramètre unique de l'ex-table `parametres` du legacy rejoint `AppSettings` via un nouvel onglet « Gestion de parc ». Décisions, preuves de code legacy et reste à faire : `references/gestion-de-parc/ANALYSE-PARAMETRES.md` § 6. Voir sections Modèles et Relations, Services et Logique Métier, Routing.
- **2026-07-14** : Introduction du groupe de middlewares `axn-auth` (`auth` + `two-factor-totp` + `two-factor-mail` + `check-user-must-change-password`), défini dans `bootstrap/app.php` et appliqué au groupe de routes admin ainsi qu'au groupe `static-auth` (qui ne posait auparavant qu'`Authenticate::class`, laissant les pages statiques authentifiées contourner la 2FA). Voir section Middleware et Sécurité.
- **2026-04-29 (audit qualité post-L13)** :
  - Sécurité : échappement (`e()`) des `settings()` injectées dans la popup carte de la page Contact ; `{!! old('message') !!}` corrigé en `{{ }}` dans le formulaire de contact ; `throttle:5,1` ajouté sur `POST /contact`.
  - Nouveau middleware `App\Http\Middleware\Headers\AddSecurityHeaders` (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Permissions-Policy`) enregistré globalement à côté de `AddHstsHeader` et `RemoveHeaders`.
  - Validation du logo admin renforcée (`mimes:png,jpg,jpeg,webp,svg`, `max:2048`, `dimensions:max_width=1200,max_height=400`).
  - Cohérence : `declare(strict_types=1)` ajouté aux 5 fichiers applicatifs qui en manquaient (controllers `Pages\*`, `Mail\ContactForm`, `Console\Commands\GenerateSitemap`).
  - Refactor `AppSettings::updateWithRequest()` piloté par les const `SIMPLE_FIELDS` / `PHONE_FIELDS` (réduction de 22 blocs `if ($request->has())` à une boucle, comportement préservé).
- **2026-04-29** : Migration Laravel 12 → 13 (bumps de dépendances, renommage `ValidateCsrfToken` → `PreventRequestForgery` dans `config/sanctum.php`, retrait temporaire de `axn/laravel-models-scanner`, exclusion de `lang/` des paths rector)
- **2025-11-04** : Correction bug AppSettings multi-onglets (voir section Services et Logique Métier)

---

## Table des matières

1. [Architecture Globale](#architecture-globale)
2. [Structure des Controllers](#structure-des-controllers)
3. [Modèles et Relations](#modèles-et-relations)
4. [Services et Logique Métier](#services-et-logique-métier)
5. [Providers et Configuration](#providers-et-configuration)
6. [Middleware et Sécurité](#middleware-et-sécurité)
7. [Helpers et Utilitaires](#helpers-et-utilitaires)
8. [Système de Requêtes (Form Requests)](#système-de-requêtes)
9. [View Composers](#view-composers)
10. [Routing](#routing)
11. [Bonnes Pratiques Observées](#bonnes-pratiques-observées)
12. [Points d'Amélioration Potentiels](#points-damélioration-potentiels)

---

## Architecture Globale

### Paradigme
Le projet suit une **architecture en couches** inspirée du pattern MVC enrichi :

```
┌─────────────────────────────────────────┐
│           Routes (web.php)              │
│  - Déclaration des endpoints            │
│  - Middleware de protection             │
└──────────────┬──────────────────────────┘
               │
┌──────────────▼──────────────────────────┐
│       Controllers (légers)              │
│  - Orchestration                        │
│  - Délégation aux services              │
└──────────────┬──────────────────────────┘
               │
┌──────────────▼──────────────────────────┐
│     Form Requests (Validation)          │
│  - Règles de validation                 │
│  - Préparation des données              │
└──────────────┬──────────────────────────┘
               │
┌──────────────▼──────────────────────────┐
│     Services (Logique métier)           │
│  - AppSettings                          │
│  - Traitement complexe                  │
└──────────────┬──────────────────────────┘
               │
┌──────────────▼──────────────────────────┐
│     Models (Data Layer)                 │
│  - Eloquent ORM                         │
│  - Relations                            │
└──────────────┬──────────────────────────┘
               │
┌──────────────▼──────────────────────────┐
│         Base de données                 │
└─────────────────────────────────────────┘
```

### Philosophie de Code
- **Strict Types**: Tous les fichiers PHP utilisent `declare(strict_types=1)` pour une typage fort
- **Single Responsibility**: Chaque classe a une responsabilité unique et bien définie
- **Injection de Dépendances**: Utilisation intensive du container Laravel
- **Convention over Configuration**: Respect des conventions Laravel

---

## Structure des Controllers

### Hiérarchie

```
app/Http/Controllers/
├── Controller.php                    # Base controller (vide)
├── Admin/
│   ├── DashboardController.php       # Tableau de bord admin
│   ├── Clients/                      # Fiche client et domaines rattachés (postes, imprimantes, contrats, interventions…)
│   ├── Parameters/
│   │   ├── AppSettings/              # Onglets des réglages (coordonnées, société, contacts, interface admin, gestion de parc)
│   │   └── Referentiel/              # Référentiel « gestion de parc »
│   └── Profile/
│       └── NotificationsController.php
└── EspaceClient/                     # Extranet client (guard `client`)
```

Il n'y a **pas de front public** (supprimé le 2026-09-23) : aucun controller hors `Admin/` et
`EspaceClient/`. La route `/` (nommée `home`) est une closure de redirection vers
`admin.dashboard` (voir Routing).

### Analyse des Controllers

#### 1. DashboardController.php

**Localisation**: `app/Http/Controllers/Admin/DashboardController.php`

```php
class DashboardController
{
    public function index(AxnAnnouncements $announcements): View
    {
        return view('admin.dashboard', [
            'announcements' => $announcements->get(),
        ]);
    }
}
```

**Architecture**:
- **Pattern**: Simple Controller
- **Injection**: Dépendance `AxnAnnouncements` injectée automatiquement
- **Typage**: Retour typé `View`

**Points clés**:
- Controller extrêmement léger (3 lignes utiles)
- Type hint fort sur la dépendance
- Retour de vue avec données structurées

#### 2. AppSettingsController.php

**Localisation**: `app/Http/Controllers/Admin/Parameters/AppSettingsController.php`

```php
class AppSettingsController
{
    public function edit(): View
    {
        return view('admin.parameters.app-settings.index');
    }

    public function update(
        AppSettingsRequest $request,
        AppSettings $settings
    ): RedirectResponse {
        $settings->updateWithRequest($request);

        notify()->success('Les réglages de l\'application ont été modifiés.');

        return back()->withFragment($request->active_tab);
    }
}
```

**Architecture**:
- **Pattern**: Resource Controller (partiel)
- **Séparation des responsabilités**:
  - Validation déléguée à `AppSettingsRequest`
  - Logique métier déléguée à `AppSettings`
- **UX**: Retour à l'onglet actif après sauvegarde (`withFragment`)

**Points clés**:
- Injection de la Form Request pour validation automatique
- Service `AppSettings` géré via singleton
- Notification utilisateur via helper `notify()`
- Gestion du fragment URL pour maintenir l'état de l'UI

---

## Modèles et Relations

### Structure Actuelle

```
app/Models/
├── User.php                  # + users.admin_theme (thème d'interface), voir Thèmes utilisateur
├── ModeleReferentiel.php     # abstrait : base des tables du référentiel « gestion de parc »
├── ParametreSimple.php       # abstrait : paramètres simples (ex-t00_liste), une table par famille
├── Marque.php, TypePoste.php, EtatTache.php…  # 14 sous-classes, voir App\Enums\TypeParametreSimple
├── Processeur.php
├── Carte.php
├── Logiciel.php
├── Ecran.php
├── ModeleImprimante.php
├── Peripherique.php
├── ModelePoste.php
└── TypePosteAvecEcran.php
```

### Référentiel « gestion de parc »

Transposition du domaine « Paramètres » de l'application legacy `gestion-de-parc`. **Toute règle
métier de ce domaine est sourcée** (fichier legacy + ligne) dans
`references/gestion-de-parc/ANALYSE-PARAMETRES.md` ; la section 6 de ce document recense les
43 décisions d'arbitrage (`D1`…`D43`) et leur justification. Les en-têtes des migrations et les
docblocks des modèles renvoient à ces identifiants : **ne pas modifier un comportement de ce
domaine sans mettre à jour la décision correspondante.**

Points structurants à connaître avant d'y toucher :

- **Paramètres simples** : une table par famille de l'ancienne `t00_liste` (14 tables, enum
  `App\Enums\TypeParametreSimple`, modèle abstrait `App\Models\ParametreSimple`). Les clés
  étrangères pointent chacune vers sa table : le schéma garantit l'appartenance. Ajouter un
  paramètre = un cas de l'enum + un modèle + une table (migration) ; écran, menu, policy
  (`ParametreSimplePolicy`, enregistrée sur la classe de base) et factory sont génériques.
  Leurs ids repartent de 1 ; `legacy_id` conserve l'ancien `id_liste` pour les imports.
- **Les ids des autres tables du référentiel sont ceux du legacy** : ne jamais renuméroter.
- **Indicateur `actif`** = dépréciation douce : un élément inactif disparaît des listes de saisie,
  *sauf* s'il est la valeur déjà enregistrée sur la fiche consultée
  (`ModeleReferentiel::scopeActifsOuCourant()`, `ParametreSimple::options()`).
- **Suppression** : jamais directe. `RemplacementReferentielService` exige que l'élément soit
  inactif **et** qu'il ne soit plus référencé — et refuse la suppression tant qu'une table
  référençante déclarée n'existe pas dans le schéma (l'absence de référence n'y serait pas
  démontrable). Les noms de tables cibles de la phase inventaire sont déclarés dans
  `TypeParametreSimple::references()` et `RemplacementReferentielService::REFERENCES` : les respecter,
  ou mettre ces deux cartes à jour.
- `AuthorableTrait` met le garde d'authentification en cache statique ; `ModeleReferentiel` et
  `TypePosteAvecEcran` redéfinissent `getAuthInstance()` pour le résoudre à chaque appel.


### User Model

**Localisation**: `app/Models/User.php`

```php
namespace App\Models;

use Axn\UsersAccess\Models\User as BaseModel;

/**
 * @mixin IdeHelperUser
 */
class User extends BaseModel
{
    //
}
```

**Architecture**:
- **Pattern**: Héritage de package
- **Base**: Étend `Axn\UsersAccess\Models\User`
- **Fonctionnalités héritées**:
  - Authentification
  - Roles & Permissions (Spatie)
  - Two-Factor Authentication
  - Password management
  - Authentication logs

**Points clés**:
- Modèle vide = toute la logique est dans le package parent
- Annotation `@mixin` pour l'IDE helper
- Extensibilité: Possibilité d'ajouter des méthodes/relations custom

### Modèles des Packages

Depuis la suppression du front public (2026-09-23), les packages de contenu éditorial
(`axn/laravel-editorial-pages`, `axn/laravel-menus`, `spatie/laravel-tags`,
`axn/laravel-seo-meta-fields`) et leurs modèles `Page` / `Menu` / `Tag` n'existent plus. Restent
fournis par des packages :

```
Packages utilisés:
├── axn/laravel-users-access
│   └── Models/User.php             # Base de App\Models\User (rôles, 2FA, mots de passe)
├── axn/laravel-authentication-logs
│   └── AuthenticationLog           # Journal des connexions
└── spatie/laravel-medialibrary
    └── Models/Media.php            # Médias (images, fichiers)
```

### Relations fournies par les packages

```php
User (1) ────< (N) AuthenticationLog
```

### Traits Utilisés

- `HasMedia` + `InteractsWithMedia` (Spatie MediaLibrary)
- `AuthorableTrait` (`axn/laravel-eloquent-authorable`)

---

## Services et Logique Métier

### AppSettings Service

**Localisation**: `app/Services/Settings/AppSettings.php`

> **⚠️ BUG CORRIGÉ (2025-11-04, durci 2026-04-29)** : La version originale effaçait les données des autres onglets lors de la sauvegarde.
> La méthode `updateWithRequest()` a d'abord été modifiée pour utiliser `$request->has()`, puis refactorée le 2026-04-29 pour piloter le traitement par des const arrays — ce qui rend impossible d'oublier la garde `has()` en ajoutant un nouveau champ.

**Architecture actuelle (après refactor 2026-04-29)** :

```php
class AppSettings extends CachedValuestore
{
    /** Champs simples : copiés tels quels s'ils sont présents dans la requête. */
    private const array SIMPLE_FIELDS = [
        'adresse', 'adresse_complement', 'code_postal', 'ville',
        'latitude', 'longitude', 'zoom_carte',
        'email',
        'website', 'linkedin', 'facebook', 'instagram', 'twitter', 'youtube',
        'forme_juridique', 'raison_sociale', 'raison_sociale_complement',
        'siret', 'code_ape', 'numero_tva_intracommunautaire',
        'admin_title',
    ];

    /** Champs téléphone formatés en deux versions (national + E164). */
    private const array PHONE_FIELDS = ['telephone', 'telephone_2'];

    public function updateWithRequest(AppSettingsRequest $request): void
    {
        $dataToUpdate = [];

        foreach (self::SIMPLE_FIELDS as $field) {
            if ($request->has($field)) {
                $dataToUpdate[$field] = $request->input($field);
            }
        }

        foreach (self::PHONE_FIELDS as $field) {
            if ($request->has($field)) {
                $dataToUpdate += $this->formatPhoneField($field, $request);
            }
        }

        if ($request->has('admin_logo') || $request->has('admin_logo_remove')) {
            $dataToUpdate['admin_logo'] = $this->handleLogoUpload('admin_logo', $request);
        }

        $this->put($dataToUpdate);

        foreach ($dataToUpdate as $key => $value) {
            if (empty($value)) {
                $this->forget($key);
            }
        }
    }
}
```

**Architecture** :
- **Pattern** : Repository Pattern adapté pour les settings
- **Héritage** : Étend `CachedValuestore` (package `axn/cached-valuestore`)
- **Stockage** : Fichier JSON (`storage/app/app-settings.json`)
- **Cache** : Automatique via le parent

**⚠️ RÈGLE IMPORTANTE** : pour ajouter un nouveau champ d'app-setting, **ajouter sa clé dans `SIMPLE_FIELDS` ou `PHONE_FIELDS`** et c'est tout. Ne jamais ouvrir un nouveau bloc `if ($request->has(...))` à la main : c'est ce qui avait causé la régression du 2025-11-04. Si un champ a un traitement particulier (upload de fichier, formatage métier), suivre le pattern de `admin_logo` / `formatPhoneField()`.

**Responsabilités**:
1. **Validation des numéros de téléphone** (via `propaganistas/laravel-phone`)
   - Format national: `01 23 45 67 89`
   - Format E164: `+33123456789`
2. **Gestion du logo admin**
   - Upload
   - Suppression
   - Invalidation du cache Glide
3. **Nettoyage des valeurs vides**

**Méthodes privées**:

```php
private function handleLogoUpload(string $key, AppSettingsRequest $request)
{
    $filename = $this->get($key);

    if ($request->has($key.'_remove')) {
        $this->deleteExistingLogo($filename);
        return null;
    }

    if ($request->hasFile($key) && $request->file($key)->isValid()) {
        $this->deleteExistingLogo($filename);
        $filename = $request->file($key)->store('/', 'images');
    }

    return $filename;
}

private function deleteExistingLogo($filename): void
{
    if ($filename) {
        Storage::disk('images')->delete($filename);
        Glide::server('images')->deleteCache($filename);
    }
}
```

**Points clés**:
- Gestion fine des suppressions de fichiers
- Invalidation du cache Glide (serveur d'images)
- Séparation des responsabilités (méthodes privées)

### Tiroir de prévisualisation (Livewire) — `ClientDomainDrawer`

**Localisation**: `app/Livewire/ClientDomainDrawer.php`, vue `resources/views/livewire/client-domain-drawer.blade.php`.

Pattern introduit pour éviter la redirection pleine page systématique depuis la fiche client (`admin/clients/{client}/modifier`) vers les sous-listes (postes, imprimantes…) : un aperçu de 8 lignes s'ouvre dans un tiroir latéral sans quitter la fiche, avec un lien « Ouvrir la liste complète » vers la page dédiée existante (recherche avancée, tri, export, pagination — jamais dupliqués dans le tiroir).

**Composant unique, pas un par domaine** : `ClientDomainDrawer::domaines()` est un registre `array<string, array{label, icone, route, colonnes, total, lignes}>`. Ajouter un domaine au tiroir = ajouter une entrée à ce registre, pas créer un nouveau composant Livewire. Actuellement pris en charge : `postes`, `imprimantes`.

**Déclenchement depuis un bouton hors du composant** : le composant Livewire est monté une seule fois sur la fiche client (`<livewire:client-domain-drawer :client="$client" />`), mais les boutons « Aperçu » déclencheurs vivent dans les lignes de la liste des domaines (Blade classique, pas dans l'arbre du composant). Le couplage se fait par événement global plutôt que par référence directe :
- Le bouton combine un attribut Bootstrap natif (`data-bs-toggle="offcanvas" data-bs-target="#client-domain-drawer"`, ouverture visuelle instantanée côté client) et un `onclick="Livewire.dispatch('ouvrir-domaine-client', { domaine: '...' })"` (événement Livewire global).
- Le composant écoute via l'attribut `#[On('ouvrir-domaine-client')]` sur sa méthode `ouvrir()`.
- Aucun JavaScript custom écrit pour l'ouverture/fermeture : l'offcanvas Bootstrap 5 gère sa propre animation/accessibilité, `data-bs-dismiss="offcanvas"` gère la fermeture visuelle, `wire:click="fermer"` resynchronise juste l'état serveur.

**Piège évité** : les 12 domaines de la fiche client n'ont pas tous une notion de statut actif/inactif homogène (`Poste`/`Imprimante` ont `actif`, `DemandeIntervention` a un `etat_id` nullable, `Procedure` a `visible_client`…) — le registre du tiroir ne suppose donc rien de commun entre domaines au-delà de `total()`/`lignes()`/`colonnes`, chaque entrée reste responsable de sa propre requête.

### Conformité des licences logicielles — `ClientLogiciel`

**Localisation**: `app/Models/ClientLogiciel.php` (scopes `enDepassement`/`jamaisInstallees`/méthode `conformite()`), permission `view license keys` (migration `2026_09_18_160000_insert_gestion_parc_permissions.php`).

Détecté en concevant l'écran « Logiciels » sur des données réelles : sur 19 licences d'un même client, 6 n'avaient jamais été installées sur un poste et 1 dépassait son nombre de licences achetées (non-conformité), sans qu'aucun signal n'existe côté legacy ni côté admin actuel.

**Une seule source de vérité pour deux écrans** (décision produit explicite : ne pas recalculer deux fois) : les scopes `ClientLogiciel::scopeEnDepassement()` et `scopeJamaisInstallees()` sont utilisés à la fois par la synthèse de la liste « Logiciels » d'un client (`ClientsLogicielsController::list()`) et — prévu pour le tableau de bord global — par un comptage inter-clients (`ClientLogiciel::enDepassement()->count()` sans scoper sur un client). Le statut par ligne (`conformite()`) réutilise `postes_count` s'il a déjà été chargé par un `withCount('postes')` en amont plutôt que de relancer une requête par ligne.

**Piège évité (HAVING perdu dans un `where(Closure)`)** : `Axn\SearchHelpers\Listing::applySearch()` enveloppe systématiquement `applyAdvancedSearch()` dans un `$query->where(function ($query) { ... })`. Or `Builder::addNestedWhereQuery()` ne remonte que le tableau `wheres` de la requête imbriquée vers la requête parente — un `havingRaw()` posé à l'intérieur de `applyAdvancedSearch()` est silencieusement perdu (aucune erreur, le filtre ne fait juste rien). Le filtre « anomalies » de `ClientsLogicielsListing` réécrit donc le compteur de postes en sous-requête corrélée directement dans un `whereRaw()`, plutôt que de réutiliser l'alias `postes_count` du `withCount()` via `HAVING`. À refaire pour tout futur filtre avancé qui dépendrait d'un compteur de relation.

**Piège évité (fuite de clé via le bouton copier)** : le composant `<x-btn-copy>` (blade-ui-kit-bootstrap) place la valeur à copier en clair dans un attribut `data-buk-copy-text`, lisible depuis l'inspecteur du navigateur même si le texte affiché est masqué. Le bouton copier n'est donc rendu que dans la branche où l'utilisateur a la permission `view license keys` — jamais à côté d'une valeur masquée.

---

## Thème Horizon (back-office)

### Entrées SASS

- `resources/sass/admin/app.scss` : back-office avec le thème Horizon, compilé vers `assets/css/admin/app.css`. Trois points d'insertion dans `resources/sass/admin/horizon/` : `_bootstrap-variables.scss` (avant Bootstrap), `_sb-admin-variables.scss` (après Bootstrap, peut utiliser `$primary`…) et `_components.scss` (en fin de chaîne, il n'importe que les partiels de `horizon/components/`).
- Thèmes utilisateur : `horizon/_themes.scss` (tokens `--hz-*`, après Bootstrap), `horizon/_fonts.scss` (`@font-face`) et `horizon/_runtime-bridge.scss` (pont `--bs-*`, avant les composants) sont importés dans `app.scss` ; voir section Thèmes utilisateur.
- Les variables du projet dans `resources/sass/admin/bootstrap/_options.scss` et `_variables.scss` sont en `!default` : les variables Horizon étant posées avant Bootstrap, elles priment. Ne pas retirer les `!default`.
- `resources/sass/espace-client/app.scss` : chaîne d'origine du back-office (sans Horizon), importée depuis `../admin/…`. Feuille dédiée à `layouts.espace-client` (`assets/css/espace-client/app.css`, pipeline `webpack.mix.js`), isolée pour que l'espace client ne subisse pas les variables et composants Horizon.

### Rail de navigation

`horizon/components/_sidenav.scss` : sur bureau (lg+), le menu est un rail d'icônes (`$sb-sidenav-base-width`) qui se déploie en surimpression au survol ou au focus (`:hover`, `:focus-within`), sans décaler le contenu ni JavaScript. Chaque libellé de premier niveau doit être dans `<span class="sb-nav-link-label">` (`resources/views/layouts/partials/admin/menu*.blade.php`) : replié, il est masqué visuellement (technique visually-hidden) mais reste lu par les lecteurs d'écran. Un lien de menu sans `sb-nav-link-label` serait sans nom accessible en mode replié.

### Composant `<x-clients.listing-card>`

`resources/views/components/clients/listing-card.blade.php`, styles `horizon/components/_listing-card.scss`. Carte des écrans liste (clients, domaines du client et archives, référentiel parc, accès utilisateurs) : le slot reçoit le formulaire de recherche et le tableau. Props : `items` et `action` (obligatoires), `perPageSelect` et `perPage` (optionnelles). Règles : le pied (« Affichage de X à Y sur Z » et pagination) n'apparaît que si `items` est un paginator ; le sélecteur « par page » n'apparaît que si le total dépasse la plus petite option. Classes d'éléments : `listing-card__name` (nom tronqué sur une ligne), `listing-card__date` (chiffres à chasse fixe), `listing-card__footer-start`.

### Fiche client (`admin/clients/{client}/modifier`)

`resources/views/admin/clients/edit.blade.php`, styles `horizon/components/_fiche-client.scss`.

- **Sommaire vertical** : `.fiche-contexte` contient un `.nav.fv-tabs` (`role="tablist"`, `aria-orientation="vertical"`) dont chaque bouton est un onglet Bootstrap `data-bs-toggle="pill"` ; les panneaux `.tab-pane` (`#fiche-pane-{id}`) sont dans `.tab-content.fv-main`. L'onglet actif est persisté dans le fragment d'URL (`history.replaceState`, `#{id}`), relu au chargement (`#fiche-tab-{id}`).
- **Colonne de contexte** : `.fv-ctx`, collée sous le topnav (`position: sticky`, dès `xl`) et défilante si trop haute ; le sommaire (`.fv-tabs`) est collant dès `lg`.
- **Tiroir d'édition** : offcanvas `#fiche-edition` (`.fv-drawer`) qui contient le vrai formulaire, via `resources/views/admin/clients/partials/form-sections.blade.php` (`niveauTitre` = 3), partiel partagé avec la création (`partials/form.blade.php`, `create.blade.php`). Les boutons « Modifier » l'ouvrent en ciblant une section (`data-fiche-section`).
- **Erreur de validation** : si `$errors->any()`, le tiroir porte `data-fiche-rouvrir="{section en erreur}"` ; le script de la vue le rouvre automatiquement sur cette section puis retire l'attribut.
- **Tiroir de lecture** : `#client-domain-drawer` (Livewire `ClientDomainDrawer`, voir § Tiroir de prévisualisation) est monté une seule fois sur la page.

### Surcharges de vues de packages

À comparer avec la version du package lors d'une montée de version de `axn/laravel-sb-admin` ou `axn/laravel-users-access` :

- `resources/views/vendor/sb-admin/layout-auth.blade.php` (layout des pages de connexion, charge `assets/css/admin/app.css`).
- `resources/views/vendor/users-access/admin/access/` : `roles/list.blade.php`, `users/list.blade.php`, `users/archives.blade.php`, `users/partials/list-table.blade.php`, `users/partials/archives-table.blade.php`.

### Statistiques du tableau de bord

`app/Services/Dashboard/StatistiquesDemandesInterventions.php` (classe `final`) : agrégats des demandes d'intervention tous clients confondus, histogramme mensuel (`NOMBRE_MOIS_HISTOGRAMME`) et répartition par état (`NOMBRE_ETATS_DETAILLES` états détaillés, le reste sous « Autres »). Une requête agrégée (`GROUP BY`) par méthode, libellés d'état par jointure sur `etats_taches`.

## Thèmes utilisateur (back-office)

Un utilisateur du back-office choisit son thème dans **Profil > Apparence** (`admin/profil/apparence`). Le choix est stocké dans `users.admin_theme` et appliqué côté serveur sur `<html>` dès la page suivante. Les écrans, menus et tailles ne changent pas : seuls couleurs, police, rayons, ombre et bordure de carte changent.

| Thème | Valeur | Mode | Police |
|---|---|---|---|
| Horizon (défaut) | `horizon` | clair | pile système |
| Ardoise | `ardoise` | clair | Inter |
| Papier | `papier` | clair | Source Sans 3, titres en Source Serif 4 |
| Nuit | `nuit` | sombre | Inter |
| Contraste | `contraste` | clair | Atkinson Hyperlegible Next |
| Prune | `prune` | clair | Source Sans 3 |

### Stockage et rendu

- **Colonne** : `users.admin_theme` (`string(20)` nullable, migration projet `2026_10_28_100000_add_admin_theme_to_users_table`, nom préfixé car le package users-access emploie déjà « theme » pour ses vues). `NULL` = Horizon. Pas de cast Eloquent : une valeur retirée plus tard ne doit pas lever d'exception.
- **Enum** `app/Enums/AdminTheme.php` : `default()`, `fromStored()`, `forUser()` (repli sur Horizon pour un invité, une valeur absente ou inconnue), `libelle()`, `colorMode()` (`dark` pour Nuit seulement), `options()`. `User::adminThemeEnum()` en est le raccourci (le nom `adminTheme()` est évité : Eloquent le prendrait pour un accesseur de la colonne).
- **Layout** : `resources/views/vendor/sb-admin/layout.blade.php` est une copie 1:1 de `vendor/axn/laravel-sb-admin/resources/views/layout.blade.php` avec `data-theme="…" data-bs-theme="…"` sur `<html>`. La variable `$adminTheme` vient d'un view composer de `ViewServiceProvider` (utilisateur déjà chargé par la page : aucune requête de plus). **À comparer avec le layout du package à chaque montée de version de `axn/laravel-sb-admin`** (même vigilance que pour `layout-auth`). Connexion (`layout-auth`), pages d'erreur (`layout-error`) et espace client n'ont aucun attribut : thème Horizon.
- **Profil** : `AppearanceController` (`edit`, `update`), `UpdateAppearanceRequest` (`Rule::enum(AdminTheme::class)`), routes `admin.profile.appearance.edit|update`, onglet enregistré dans `AppServiceProvider::registerProfileTabs()`, fil d'Ariane dans `breadcrumbs/admin/profile.php`, vue `admin/profile/appearance.blade.php`, textes dans `lang/fr/appearance.php`. L'utilisateur n'est jamais lu depuis la requête : seul son propre thème est modifiable. L'écriture passe par `forceFill()->save()` : Eloquent met en cache la liste des colonnes « guardables » et, dans un processus qui migre puis écrit (les tests), `update()` ignorerait la colonne ajoutée par migration.
- **Impersonation** : le layout est partagé, l'utilisateur emprunté voit donc son propre thème.

### Tokens `--hz-*` (`resources/sass/admin/horizon/_themes.scss`)

Seule feuille qui porte des couleurs, polices, rayons et ombres. Une map SASS par thème (`$hz-horizon` pour le défaut, `$hz-themes` pour les autres, fusionnés sur Horizon : un thème est autonome) est émise par le mixin `hz-emit()` sous `:root, [data-theme="horizon"]` et `[data-theme="x"]`. Le sélecteur est `[data-theme]` et non `html[data-theme]` : la miniature d'un thème (carte du profil) reçoit ses tokens localement, sans JavaScript.

- Groupes de tokens : rail (`--hz-rail-*`, dont `--hz-rail-edge` et `--hz-rail-active-bar`), texte (`--hz-heading`, `--hz-ink`, `--hz-muted`, `--hz-emphasis`), accent (`--hz-accent`, `-hover`, `-active`, `-soft`, `--hz-on-accent`, `--hz-link`, `--hz-focus`), surfaces (`--hz-canvas`, `--hz-surface`, `--hz-surface-alt`, `--hz-border`, `--hz-border-strong`), tons (`--hz-success|warning|danger|info|secondary` + `-subtle`, `-emphasis`, `-border`, `-hover`, `-active`, `--hz-on-*`), formes (`--hz-radius*`, `--hz-card-border`, `--hz-shadow-*`), polices (`--hz-font-body`, `--hz-font-heading`), graphiques (`--hz-chart-1..5`, `--hz-chart-muted`), variantes `-rgb` pour `rgba(var(--hz-accent-rgb), .1)`.
- **Variantes générées** : hover, active, aplat léger, emphasis et bordure d'un ton sont calculés par SASS (`tint-color` / `shade-color`, formules de Bootstrap) sauf si la map les fournit. Pour Horizon elles valent donc exactement les anciennes valeurs compilées.
- **Règle** : plus aucune couleur SASS dans `horizon/components/` ; on lit `var(--hz-*)`.
- Valeurs de Nuit : tons clairs (texte foncé dessus via `--hz-on-*`), bordure de champ à 3:1 (`--hz-border-strong`), `color-scheme: dark`, `data-bs-theme="dark"` sur `<html>`.

### Pont Bootstrap (`resources/sass/admin/horizon/_runtime-bridge.scss`)

Bootstrap compile ses couleurs en SASS (`tint-color`, `shade-color`, `color-contrast`, `rgba`) : elles ne peuvent pas recevoir `var()`. Le pont, importé après Bootstrap, réécrit en CSS les `--bs-*` (corps, liens, bordures, tons, rayons, police) et les règles concernées (`.btn-*` et `.btn-outline-*`, `.text-bg-*`, champs et cases en focus, onglets, pagination, listes, `.bg-white`, tableaux et boutons clairs en thème sombre, bandeaux preprod, SweetAlert2) à partir des tokens. Les variables SASS lues directement par une propriété (`$sb-*` du package, `$card-bg`, `$table-*`, `$input-border-color`, `$dropdown-box-shadow`) reçoivent `var()` dans `_sb-admin-variables.scss` et `_bootstrap-variables.scss`. `$enable-dark-mode: true` est posé dans `horizon/_bootstrap-variables.scss` (pas dans `bootstrap/_options.scss`, partagé avec l'espace client). Le sous-arbre `data-bs-theme="dark"` du topnav (posé par le package) reçoit les mêmes variables que la page.

Encore figé, volontairement : `.table-*` en thème clair (2 usages), `.btn-light|dark` en thème clair (0 usage), `--bs-gray-*`, `--bs-code-*`, `.card-domain:hover` et `.required-field-marker` (partiels communs avec l'espace client, ce dernier corrigé en thème sombre seulement).

### Polices auto-hébergées

`resources/fonts/<famille>/` (woff2 variables, sous-ensemble latin, licence `OFL.txt` à côté) copié par `webpack.mix.js` (`mix.copy`) vers `public/assets/fonts/`. `@font-face` dans `horizon/_fonts.scss` (chemins absolus `/assets/fonts/…`, `font-display: swap`, `size-adjust: 105%` pour Source Sans 3). Une `@font-face` n'est téléchargée que si un élément l'utilise : Horizon ne charge rien, chaque thème ne charge que ses polices. Aucun CDN. Les fichiers viennent de `@fontsource-variable/*` (OFL-1.1), récupérés par `npm pack` hors projet : `package.json` n'est pas modifié.

### Ajouter un 7e thème

1. Ajouter un case à `App\Enums\AdminTheme` (valeur en minuscules, `libelle()`, `colorMode()` si sombre).
2. Ajouter l'entrée du même nom dans `$hz-themes` de `_themes.scss` (surcharges fusionnées sur Horizon : couleurs, `radius-*`, `card-border`, `shadow-*`, `font-body`, `font-heading`, `chart-*`, `menu-header-*`, `rail-active-bar`) ; thème sombre : `color-scheme: dark`, tons clairs avec `on-*` foncé, `btn-shade: 12%`.
3. Vérifier les hex au script de contraste : texte >= 4,5:1 sur surface et sur fond, texte du bouton sur l'accent, tons en texte sur surface, hover d'un bouton à texte blanc jamais éclairci, champs à 3:1 en non-texte.
4. Si une police nouvelle : woff2 + `OFL.txt` dans `resources/fonts/`, `@include hz-font-face(...)` dans `_fonts.scss`.
5. Textes dans `lang/fr/appearance.php` (clé `themes.<valeur>`). Le test `tests/Unit/AdminThemeTest.php` vérifie la synchro enum / `_themes.scss` ; `tests/Feature/AdminThemeTest.php` et `AdminAppearanceTest.php` couvrent le rendu et l'enregistrement.
6. Recette navigateur du thème sur les écrans clés (tableau de bord, listes, fiche client, tiroirs, formulaires avec erreurs, modale, listes Tom Select, profil) à 1440 et 390 px : contrastes, zones figées, débordements.

### Espace client

`resources/sass/espace-client/app.scss` reste la chaîne d'origine isolée : elle n'importe ni `_themes`, ni le pont, ni les composants Horizon, et `layouts/espace-client.blade.php` ne pose aucun `data-theme`. L'espace client n'est pas concerné par les thèmes.

## Providers et Configuration

### AppServiceProvider

**Localisation**: `app/Providers/AppServiceProvider.php`

```php
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AppSettings::class,
            fn (): AppSettings => AppSettings::make(
                $this->app->make('path.storage').'/app/app-settings.json'
            )
        );
    }

    public function boot(): void
    {
        $this->app->make(UrlGenerator::class)->forceHttps();
        $this->bootDatabaseEncryptionKey();
        $this->setMailAlwaysToAddress();
        $this->bootAuth();
    }
}
```

**Architecture**: Point central de configuration de l'application

#### Méthodes clés

##### 1. register() - Enregistrement du Singleton

```php
$this->app->singleton(AppSettings::class,
    fn (): AppSettings => AppSettings::make(
        $this->app->make('path.storage').'/app/app-settings.json'
    )
);
```

**Pattern**: Singleton via le container Laravel
**Effet**: Une seule instance d'AppSettings pour toute l'application

##### 2. bootDatabaseEncryptionKey()

```php
protected function bootDatabaseEncryptionKey(): void
{
    $databaseEncryptionKey = $this->app['config']['settings']['database_encryption_key'];

    if ($databaseEncryptionKey === null || $databaseEncryptionKey === '') {
        return;
    }

    $databaseEncryptionKey = base64_decode(Str::after($databaseEncryptionKey, 'base64:'));

    Model::encryptUsing(new Encrypter(
        $databaseEncryptionKey,
        $this->app['config']['app']['cipher']
    ));
}
```

**Rôle**: Configure le chiffrement pour les attributs `encrypted` d'Eloquent
**Importance**: Clé de chiffrement séparée de `APP_KEY`
**Sécurité**: Immuable une fois définie (voir `.env.example:77-81`)

##### 3. setMailAlwaysToAddress()

```php
private function setMailAlwaysToAddress(): void
{
    if (AppEnv::isProd($this->app->environment())) {
        return;
    }

    $mailAlwaysToAddress = $this->app['config']['settings']['mail_always_to_address'];

    if ($mailAlwaysToAddress === null || $mailAlwaysToAddress === '') {
        return;
    }

    Mail::alwaysTo($mailAlwaysToAddress);
}
```

**Rôle**: Redirige TOUS les emails vers une adresse de test
**Sécurité**: Actif uniquement hors production
**Usage**: Évite l'envoi accidentel d'emails en dev/staging

##### 4. bootAuth()

```php
public function bootAuth(): void
{
    Changelog::authorizePatternReplacementsUsing(
        fn (): bool => is_super_admin()
    );

    AppInformations::authorizeAdvancedInformationsUsing(
        fn (): bool => is_super_admin()
    );
}
```

**Rôle**: Configure les autorisations pour les fonctionnalités avancées
**Gate**: Utilise le helper `is_super_admin()` (du package `axn/laravel-users-access`)

### ViewServiceProvider

**Localisation**: `app/Providers/ViewServiceProvider.php`

```php
class ViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Pagination Bootstrap 5
        Paginator::useBootstrapFive();

        // View Composer pour les notifications
        $this->app['view']->composer(
            ['admin.dashboard', 'adminlte3::partials.navbar.dropdown.notifications'],
            Notifications::class
        );
    }
}
```

**Architecture**:
- **Pagination**: Force Bootstrap 5 (Laravel 8+ utilise Tailwind par défaut)
- **View Composers**: Partage les données de notifications avec certaines vues

---

## Middleware et Sécurité

### Configuration Bootstrap

**Localisation**: `bootstrap/app.php`

```php
->withMiddleware(function (Middleware $middleware) {
    // Redirections authentification
    $middleware->redirectGuestsTo(fn (Request $request) => route('auth.login'));
    $middleware->redirectUsersTo(fn (Request $request) => route('home'));

    // Headers de sécurité (tous)
    $middleware->append([
        \App\Http\Middleware\Headers\AddHstsHeader::class,
        \App\Http\Middleware\Headers\RemoveHeaders::class,
    ]);

    // Headers web uniquement
    $middleware->web([
        \App\Http\Middleware\Headers\AddReferrerPolicyHeader::class,
    ]);

    // Groupes custom
    $middleware->group('static', [
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
    ]);

    $middleware->group('static-auth', [
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        'axn-auth',
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
    ]);

    // Groupe d'authentification complète AXN (voir « Groupe de middlewares axn-auth » ci-dessous)
    $middleware->group('axn-auth', [
        'auth',
        'two-factor-totp',
        'two-factor-mail',
        'check-user-must-change-password',
    ]);

    // Alias
    $middleware->alias([
        'check-user-must-change-password' => \Axn\UsersAccess\Http\Middleware\CheckUserMustChangePassword::class,
        'superadmin' => \Axn\UsersAccess\Http\Middleware\SuperAdmin::class,
        'two-factor-mail' => \Axn\UsersAccess\Http\Middleware\TwoFactorMail::class,
        'two-factor-totp' => \Axn\UsersAccess\Http\Middleware\TwoFactorTotp::class,
        'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
    ]);
})
```

### Middleware Personnalisés

#### 1. Headers de Sécurité

```
app/Http/Middleware/Headers/
├── AddHstsHeader.php              # HTTPS strict (max-age 1 an + includeSubdomains)
├── AddReferrerPolicyHeader.php    # Politique referrer (web group, paramétrable)
├── AddSecurityHeaders.php         # X-Frame-Options + X-Content-Type-Options + Permissions-Policy
└── RemoveHeaders.php              # Suppression headers serveur (X-Powered-By, Server, etc.)
```

**Rôle**: Renforcement de la sécurité HTTP

- **HSTS**: Force HTTPS pendant 1 an (`includeSubdomains`)
- **Security Headers**: `nosniff` (anti MIME-sniffing), `SAMEORIGIN` (anti-clickjacking), `Permissions-Policy` (caméra/micro/géoloc/payment/usb désactivés par défaut)
- **CSP**: **non posé** — chantier dédié (audit des sources autorisées + ramp `Content-Security-Policy-Report-Only` avant enforcement)
- **Referrer-Policy**: Contrôle des informations de référence
- **Remove Headers**: Cache la signature du serveur (Apache/nginx)

#### Échappement HTML des chaînes assemblées (XSS)

Lorsqu'un fragment HTML est assemblé en PHP puis rendu en `{!! !!}` côté Blade (par exemple une
suite de valeurs jointes par `implode('<br>', ...)`), c'est la chaîne assemblée qui constitue la
frontière de confiance. Il n'y a plus de sanitizer HTML dans le projet (`stevebauman/purify` et le
helper `clean()` ont été retirés le 2026-09-23) : l'échappement ne peut donc reposer que sur `e()`.

**Règle** : toute valeur dynamique (`settings()`, `config()`, saisie utilisateur) doit être
enveloppée par `e()` **au moment de l'assemblage** (avant le `implode`). La vue reste en
`{!! !!}` ; ne jamais « corriger » la vue en `{{ }}` (cela casserait le balisage voulu), c'est
l'assemblage qui doit échapper. Dans tous les autres cas, préférer `{{ }}`.

#### 2. Trust Proxies

**Localisation**: `app/Http/Middleware/TrustProxies.php`

Permet de faire confiance aux proxies inversés (load balancers, CDN).

### Middleware de Protection des Routes

#### Stack d'Administration

```php
Route::prefix('admin')
    ->middleware('axn-auth')                 // auth + 2FA TOTP/mail + changement mdp obligatoire
    ->can('access admin')                    // Gate Laravel
    ->group(__DIR__.'/web/admin.php');
```

**Niveaux de sécurité**:
1. **Authentification de base** (`auth`)
2. **Double authentification** (`two-factor-totp` puis `two-factor-mail`)
3. **Politique de mot de passe** (`check-user-must-change-password`)
4. **Authorization Gate** (`can:access admin`)

#### Groupe de middlewares `axn-auth`

**Pourquoi** : les routes admin empilaient manuellement `auth` + `two-factor-totp` +
`two-factor-mail` + `check-user-must-change-password` à chaque déclaration, et le groupe
`static-auth` (pages statiques authentifiées) ne posait qu'`Authenticate::class` brut — un audit
mené côté Savane a révélé que ces pages statiques authentifiées contournaient donc entièrement la
2FA. Le groupe `axn-auth` centralise la stack complète pour éliminer ce risque de contournement.

**Contenu et définition** (`bootstrap/app.php`, dans `withMiddleware`) :

```php
$middleware->group('axn-auth', [
    'auth',
    'two-factor-totp',
    'two-factor-mail',
    'check-user-must-change-password',
]);
```

**Fallback packagé** : à partir de `axn/laravel-users-access` 27.0, le package enregistre lui-même
un groupe `axn-auth` de secours (guardé — il ne s'active que si l'application ne l'a pas déjà
défini). L'application reste la source de vérité : la définition ci-dessus dans `bootstrap/app.php`
prime toujours sur le fallback du package.

**Application** :
- Groupe de routes admin (`routes/web.php`) : `->middleware('axn-auth')` au lieu de la liste inline.
- Groupe `static-auth` (pages statiques authentifiées) : `axn-auth` remplace le simple `Authenticate::class`.

**Règle** : toute route authentifiée doit utiliser `axn-auth`, jamais `auth` seul.

**Multi-guard** : si l'application ajoute un guard secondaire, définir un groupe dédié
`axn-auth-<guard>` (même contenu, adapté au guard) plutôt que de complexifier `axn-auth` ; penser à
surcharger la config des packages users-access concernés en conséquence.

**Garde-fou CI/déploiement** : la commande `php artisan users-access:audit-middlewares` (package
≥ 27.0) détecte les routes authentifiées qui n'utilisent pas `axn-auth` — à exécuter en CI ou en
étape de déploiement pour éviter une régression silencieuse comme celle qui a motivé ce groupe.

#### Paramètres Admin

```php
Route::prefix('parametres')
    ->middleware('can:manage parameters')
    ->group(__DIR__.'/admin/parameters.php');
```

**Gate**: Permission spécifique pour gérer les paramètres

#### Outils Admin

```php
Route::prefix('outils')
    ->middleware('superadmin')
    ->group(__DIR__.'/admin/tools.php');
```

**Restriction**: Réservé aux super-administrateurs

---

## Helpers et Utilitaires

**Localisation**: `app/helpers.php`

### 1. settings()

```php
function settings($key = null, mixed $default = null)
{
    if ($key === null) {
        return app(AppSettings::class);
    }

    return app(AppSettings::class)->get($key, $default);
}
```

**Usage**:
```php
// Récupère le service complet
$settings = settings();

// Récupère une valeur spécifique
$telephone = settings('telephone');
$email = settings('email', 'default@example.com');
```

**Pattern**: Facade-like helper
**Avantage**: Syntaxe concise pour accéder aux settings

### 2. duree_heures_minutes()

```php
function duree_heures_minutes(?int $minutes): string
```

**Rôle**: Formate une durée stockée en minutes (domaine demandes d'intervention / interventions) au format `HHhMM` ; `null` → `—`, valeurs négatives rendues avec le signe en tête (`-1h30`).

> Les helpers de front `clean()` (Purify), `icon()` et `bannerSrcsetAttr()` / `imageSrcsetAttr()` / `featuredImageSrcsetAttr()` ont été supprimés avec le front public le 2026-09-23. Pour du HTML dynamique, voir « Échappement HTML des chaînes assemblées » (section Middleware et Sécurité).

---

## Système de Requêtes

### AppSettingsRequest

**Localisation**: `app/Http/Requests/Admin/Parameters/AppSettingsRequest.php`

```php
class AppSettingsRequest extends FormRequest
{
    protected function prepareForValidation()
    {
        $this->redirect = url()->previous().$this->input('active_tab', '');
    }

    public function rules(): array
    {
        return [
            'telephone' => ['nullable', 'phone:FR'],
            'telephone_2' => ['nullable', 'phone:FR'],
            'email' => ['nullable', 'email'],
            'website' => ['nullable', 'bail', 'url', 'active_url'],
            'admin_logo' => ['nullable', 'image'],
            // ... autres règles
        ];
    }
}
```

**Architecture**:
- **Pattern**: Form Request Object
- **Responsabilités**:
  1. Validation des données
  2. Préparation pré-validation
  3. Messages d'erreur personnalisés
  4. Attributs lisibles

#### Méthodes

##### 1. prepareForValidation()

```php
protected function prepareForValidation()
{
    $this->redirect = url()->previous().$this->input('active_tab', '');
}
```

**Rôle**: Prépare la redirection pour revenir à l'onglet actif après validation
**Hook**: Exécuté AVANT la validation

##### 2. rules()

**Règles notables**:

```php
'telephone' => ['nullable', 'phone:FR'],
```
- Validation de numéro français
- Package: `propaganistas/laravel-phone`

```php
'website' => ['nullable', 'bail', 'url', 'active_url'],
```
- `bail`: Stop à la première erreur
- `active_url`: Vérifie que l'URL est accessible (DNS lookup)

```php
'latitude' => ['nullable', 'required_with:longitude'],
'longitude' => ['nullable', 'required_with:latitude'],
```
- Validation conditionnelle: Les deux ou aucun

##### 3. attributes()

```php
public function attributes(): array
{
    return [
        'telephone' => '« Téléphone »',
        'email' => '« E-mail »',
        // ...
    ];
}
```

**Rôle**: Remplace les noms de champs techniques par des labels lisibles dans les messages d'erreur

##### 4. messages()

```php
public function messages(): array
{
    return [
        'telephone.phone' => 'Le numéro de téléphone 1 n'est pas valide',
        'telephone_2.phone' => 'Le numéro de téléphone 2 n'est pas valide',
    ];
}
```

**Rôle**: Messages d'erreur spécifiques et contextuels

---

## View Composers

### Notifications Composer

**Localisation**: `app/View/Composers/Notifications.php`

```php
class Notifications
{
    public function compose(View $view): void
    {
        $notifications =
            AxnAnnouncements::get()
                ->transform(function ($item) {
                    $item->slug = Str::slug($item->title).'-'.$item->uuid;
                    return $item;
                });

        $view->with([
            'notifications' => $notifications,
        ]);
    }
}
```

**Architecture**:
- **Pattern**: View Composer
- **Rôle**: Injecte automatiquement les données dans certaines vues

**Vues ciblées** (défini dans `ViewServiceProvider`):
- `admin.dashboard`
- `adminlte3::partials.navbar.dropdown.notifications`

**Traitement**:
1. Récupère les annonces AXN
2. Génère un slug unique (titre + UUID)
3. Injecte dans la variable `$notifications`

**Avantage**: Les vues n'ont pas besoin de demander ces données, elles sont automatiquement disponibles

---

## Routing

### Architecture des Routes

```
routes/
├── web.php                    # Racine `/` (redirection) + montage admin et espace client
├── api.php                    # API (Sanctum)
├── console.php                # Commandes Artisan
├── static.php                 # Fichiers statiques sans session (serveurs Glide)
├── static/glide.php           # Glide::routes(['images', 'avatars'])
├── static-auth.php            # Fichiers statiques authentifiés (groupe Glide commenté)
└── web/
    ├── admin.php              # Point d'entrée admin
    │   ├── clients.php        # Clients et domaines rattachés
    │   ├── parameters.php     # Routes paramètres
    │   └── tools.php          # Routes outils
    └── espace-client.php      # Extranet client
```

### Routes Publiques

**Localisation**: `routes/web.php`

Il n'y a **plus de site public** depuis le 2026-09-23 : ni pages éditoriales (catch-all
`/{page}` du package), ni `/accueil`, ni `POST /contact`, ni routes de dev
(`test`, `theme-preview`, `fonts-preview`).

```php
// Pas de site public : la racine renvoie vers l'administration. Le nom `home`
// est conservé car utilisé par axn/laravel-users-access et axn/laravel-sb-admin.
Route::get('/', fn () => redirect()->route('admin.dashboard'))
    ->name('home');

// Admin (groupe protégé)
Route::prefix('admin')
    ->name('admin.')
    ->middleware('axn-auth')
    ->can('access admin')
    ->group(__DIR__.'/web/admin.php');

// Espace client (guard `client`)
Route::prefix('espace-client')
    ->name('espace-client.')
    ->group(__DIR__.'/web/espace-client.php');
```

**Points clés**:
- Ne pas supprimer ni renommer la route `home` : les packages users-access (réponses de login/logout) et sb-admin y redirigent.
- Nommage systématique des routes
- Protection cohérente (middleware + gates)

### Routes Admin

**Localisation**: `routes/web/admin.php`

```php
Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

// Clients (permission requise)
Route::prefix('clients')
    ->name('clients.')
    ->middleware('can:manage clients')
    ->group(__DIR__.'/admin/clients.php');

// Paramètres (permission requise)
Route::prefix('parametres')
    ->name('parameters.')
    ->middleware('can:manage parameters')
    ->group(__DIR__.'/admin/parameters.php');

// Outils (superadmin uniquement)
Route::prefix('outils')
    ->name('tools.')
    ->middleware('superadmin')
    ->group(__DIR__.'/admin/tools.php');
```

**Architecture**:
- Routes imbriquées pour organisation
- Permissions granulaires
- Préfixes et nommage hiérarchiques

### Routes Statiques

**Configuration** dans `bootstrap/app.php`:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
    then: function () {
        Route::middleware('static')
            ->group(base_path('routes/static.php'));

        Route::middleware('static-auth')
            ->group(base_path('routes/static-auth.php'));
    }
)
```

**Groupes**:
- `static`: fichiers publics sans session — aujourd'hui uniquement les serveurs Glide `images` et `avatars` (`routes/static/glide.php`, en-têtes de cache longue durée). Les serveurs `pages-*` ont été supprimés avec le front public.
- `static-auth`: fichiers nécessitant une authentification (`axn-auth`) — groupe prévu mais inutilisé (montage Glide commenté)

**Usage**: Images, PDF et autres fichiers statiques servis sans la stack `web` complète

---

## Bonnes Pratiques Observées

### 1. Type Safety

```php
declare(strict_types=1);  // TOUS les fichiers
```

✅ **Avantages**:
- Détection précoce des erreurs
- Code plus robuste
- Auto-complétion IDE améliorée

### 2. Typage Fort

```php
public function index(AxnAnnouncements $announcements): View
public function update(AppSettingsRequest $request, AppSettings $settings): RedirectResponse
```

✅ **Avantages**:
- Contrat clair
- Documentation auto-générée
- Refactoring sécurisé

### 3. Injection de Dépendances

```php
// ❌ Mauvais
public function update(Request $request)
{
    $settings = app(AppSettings::class);
}

// ✅ Bon
public function update(AppSettingsRequest $request, AppSettings $settings)
{
    // ...
}
```

✅ **Avantages**:
- Testabilité
- Découplage
- Lisibilité

### 4. Séparation des Responsabilités

**Controller** → Orchestration
```php
public function update(AppSettingsRequest $request, AppSettings $settings)
{
    $settings->updateWithRequest($request);
    notify()->success('Modifié.');
    return back();
}
```

**Service** → Logique métier
```php
public function updateWithRequest(AppSettingsRequest $request): void
{
    // Formatage téléphone
    // Gestion fichiers
    // Nettoyage données
}
```

**Form Request** → Validation
```php
public function rules(): array
{
    return ['telephone' => ['phone:FR']];
}
```

### 5. Singleton pour Configuration

```php
$this->app->singleton(AppSettings::class, ...);
```

✅ **Avantages**:
- Performance (une seule instance)
- Cohérence (mêmes données partout)
- Cache automatique

### 6. Helpers Globaux Documentés

```php
if (! function_exists('settings')) {
    /**
     * Retrieve application settings.
     * @param string $key
     * @return mixed|AppSettings
     */
    function settings($key = null, mixed $default = null)
    {
        // ...
    }
}
```

✅ **Avantages**:
- Guard `function_exists`
- PHPDoc complet
- Signature flexible

### 7. Configuration Centralisée

```php
// .env
MAIL_ALWAYS_TO_ADDRESS=test@example.com

// AppServiceProvider
if (!AppEnv::isProd()) {
    Mail::alwaysTo($mailAlwaysToAddress);
}
```

✅ **Avantages**:
- Sécurité (pas d'envoi accidentel)
- Configuration par environnement
- Guard de production

### 8. Sécurité en Profondeur

**Niveaux**:
1. Middleware `auth`
2. Middleware `two-factor-totp`
3. Middleware `two-factor-mail`
4. Middleware `check-user-must-change-password`
5. Gate `can('access admin')`
6. Permission `can('manage parameters')`
7. Role `superadmin`

✅ **Philosophie**: Defense in depth

### 9. Nommage des Routes

```php
Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
Route::prefix('admin')->name('admin.')->group(...);
Route::prefix('parametres')->name('parameters.')->group(...);
```

✅ **Convention**: Hiérarchie cohérente
- `home`
- `admin.dashboard`
- `admin.parameters.app-settings.edit`

### 10. Gestion des Fragments URL

```php
return back()->withFragment($request->active_tab);
```

✅ **UX**: Retour à l'onglet actif après sauvegarde

### 11. Validation Conditionnelle

```php
'latitude' => ['nullable', 'required_with:longitude'],
'longitude' => ['nullable', 'required_with:latitude'],
```

✅ **Logique métier**: Coordonnées complètes ou absentes

### 12. Nettoyage Automatique

```php
foreach ($this->all() as $key => $value) {
    if (empty($value)) {
        $this->forget($key);
    }
}
```

✅ **Propreté**: Pas de valeurs vides stockées

---

## Points d'Amélioration Potentiels

### 1. Tests Automatisés

✅ **État actuel** : socle Pest 5 / PHPUnit 13 en place (56 tests).

**Architecture** :

| Fichier | Rôle |
|---|---|
| `phpunit.xml` | Schéma PHPUnit 13 (`<source>` remplace `<filter><whitelist>`), base MySQL `gestion-parc-v2_testing`, coupure des appels réseau AXN |
| `tests/Pest.php` | `RefreshDatabase` sur `Feature`, helpers `actingAsUserWith()` / `actingAsSuperAdmin()` |
| `database/factories/UserFactory.php` | Factory applicative déterministe, états `superAdmin()`, `mustChangePassword()`, `unverified()`, `trashed()` |
| `tests/Unit/ArchTest.php` | Conventions de code (strict types, pas de `dd`/`dump`, suffixes, preset sécurité) |
| `tests/Feature/` | Smoke HTTP, en-têtes de sécurité, accès admin, groupe `axn-auth`, AppSettings, helpers |

**Choix structurants** :

- **MySQL plutôt que SQLite** : les migrations (rôles et permissions, référentiel « gestion de parc », migration de nettoyage du 2026-09-23) s'appuient sur des spécificités MySQL. La base `gestion-parc-v2_testing` est à créer une fois ; le mode parallèle génère ses propres bases `gestion-parc-v2_testing_test_N`.
- **Factory applicative** : celle du package users-access n'est pas autochargeable (hors PSR-4 du package) et randomise `must_change_password` / `deleted_at`, ce qui rend les tests instables.
- **Retrait de `nunomaduro/phpinsights`** : via `cmgmyr/phploc` (8.0.7, dernière version), il plafonne `phpunit/php-file-iterator` à `^6` alors que PHPUnit 13 exige `^7`. Aucune version amont ne corrige ce blocage. La qualité reste couverte par Pint, Rector et les tests d'architecture.

**Reste à couvrir** :
- Parcours d'authentification complets (2FA TOTP/mail, changement de mot de passe imposé)
- Browser tests Pest pour les parcours critiques

### 2. Documentation du Domaine Métier

❌ **Manque**: Diagrammes de flux, règles métier documentées

**Recommandations**:

```php
// app/Services/Settings/AppSettings.php

/**
 * Service de gestion des paramètres de l'application.
 *
 * Ce service gère les coordonnées de l'entreprise, les réseaux sociaux,
 * et la personnalisation de l'interface d'administration.
 *
 * Stockage: JSON fichier avec cache automatique
 * Localisation: storage/app/app-settings.json
 *
 * Règles métier:
 * - Les numéros de téléphone sont formatés en FR (national + E164)
 * - Les coordonnées géographiques sont optionnelles mais doivent être complètes
 * - Le logo admin est stocké sur le disk 'images'
 * - Les valeurs vides sont automatiquement supprimées
 *
 * @see AppSettingsRequest pour les règles de validation
 */
class AppSettings extends CachedValuestore
{
    // ...
}
```

### 3. Gestion d'Erreurs Explicite

⚠️ **État actuel**: Gestion implicite via Laravel

**Recommandation**: Exceptions métier

```php
namespace App\Exceptions;

class InvalidPhoneNumberException extends \Exception
{
    public static function forCountry(string $phone, string $country): self
    {
        return new self(
            "Le numéro '{$phone}' n'est pas valide pour le pays '{$country}'."
        );
    }
}
```

**Usage dans le service**:

```php
try {
    $phoneNumber = new PhoneNumber($telephoneNumber, 'FR');
} catch (\Exception $e) {
    throw InvalidPhoneNumberException::forCountry($telephoneNumber, 'FR');
}
```

### 4. Repositories pour la Complexité Future

⚠️ **Conseil**: Si le projet grossit, considérer le pattern Repository

**Exemple**:

```php
// app/Repositories/SettingsRepository.php
interface SettingsRepositoryInterface
{
    public function get(string $key, mixed $default = null): mixed;
    public function set(string $key, mixed $value): void;
    public function updatePhoneNumber(string $key, string $number, string $country): void;
}

class JsonSettingsRepository implements SettingsRepositoryInterface
{
    public function __construct(private CachedValuestore $store) {}

    public function updatePhoneNumber(string $key, string $number, string $country): void
    {
        $phoneNumber = new PhoneNumber($number, $country);

        $this->store->put([
            $key => $phoneNumber->formatNational(),
            $key.'_E164' => $phoneNumber->formatE164(),
        ]);
    }
}
```

**Avantage**: Logique de formatage encapsulée, testable isolément

### 5. DTOs (Data Transfer Objects)

⚠️ **Pour les données complexes**:

```php
// app/DataTransferObjects/ContactDetailsDto.php
readonly class ContactDetailsDto
{
    public function __construct(
        public string $address,
        public ?string $addressComplement,
        public string $postalCode,
        public string $city,
        public PhoneNumberDto $phone,
        public ?PhoneNumberDto $phone2,
        public EmailAddress $email,
    ) {}

    public static function fromRequest(AppSettingsRequest $request): self
    {
        return new self(
            address: $request->input('adresse'),
            // ...
        );
    }
}
```

**Avantage**: Type safety, validation centralisée, immutabilité

### 6. Actions (Single-Purpose Classes)

⚠️ **Alternative aux services complexes**:

```php
// app/Actions/UpdateAppSettings.php
class UpdateAppSettings
{
    public function __construct(
        private AppSettings $settings,
        private LogoUploadHandler $logoHandler,
        private PhoneNumberFormatter $phoneFormatter,
    ) {}

    public function execute(AppSettingsRequest $request): void
    {
        $data = [
            'adresse' => $request->input('adresse'),
            // ...
        ];

        // Format phone numbers
        $data = array_merge(
            $data,
            $this->phoneFormatter->format($request)
        );

        // Handle logo
        $data['admin_logo'] = $this->logoHandler->handle($request);

        // Store
        $this->settings->put($data);
        $this->settings->cleanEmptyValues();
    }
}
```

**Avantage**: Testabilité, composition, Single Responsibility

### 7. Events & Listeners

⚠️ **Pour les effets de bord**:

```php
// app/Events/AppSettingsUpdated.php
class AppSettingsUpdated
{
    public function __construct(
        public readonly array $oldSettings,
        public readonly array $newSettings,
    ) {}
}

// app/Listeners/ClearGlideCacheWhenLogoChanged.php
class ClearGlideCacheWhenLogoChanged
{
    public function handle(AppSettingsUpdated $event): void
    {
        if ($event->oldSettings['admin_logo'] !== $event->newSettings['admin_logo']) {
            Glide::server('images')->deleteCache($event->oldSettings['admin_logo']);
        }
    }
}
```

**Avantage**: Découplage, extensibilité, traçabilité

### 8. Jobs pour Opérations Longues

⚠️ **Si traitement lourd**:

```php
// app/Jobs/OptimizeUploadedLogo.php
class OptimizeUploadedLogo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private string $filename,
    ) {}

    public function handle(): void
    {
        // Génération des variantes
        // Compression
        // WebP conversion
    }
}
```

**Usage**:
```php
OptimizeUploadedLogo::dispatch($filename);
```

### 9. Validation Externe (Value Objects)

⚠️ **Pour la logique de domaine**:

```php
// app/ValueObjects/PhoneNumber.php
readonly class PhoneNumber
{
    private function __construct(
        public string $national,
        public string $e164,
    ) {}

    public static function fromString(string $number, string $country = 'FR'): self
    {
        $phoneNumber = new \Propaganistas\LaravelPhone\PhoneNumber($number, $country);

        if (!$phoneNumber->isValid()) {
            throw new \InvalidArgumentException("Invalid phone number: {$number}");
        }

        return new self(
            national: $phoneNumber->formatNational(),
            e164: $phoneNumber->formatE164(),
        );
    }
}
```

**Usage**:
```php
$phone = PhoneNumber::fromString($request->input('telephone'));
$settings->put('telephone', $phone->national);
$settings->put('telephone_E164', $phone->e164);
```

### 10. Observateurs Eloquent

⚠️ **Pour les hooks de modèle**:

```php
// app/Observers/UserObserver.php
class UserObserver
{
    public function created(User $user): void
    {
        // Envoyer email de bienvenue
        // Créer un profil par défaut
    }

    public function updated(User $user): void
    {
        if ($user->isDirty('email')) {
            // Email changé, demander confirmation
        }
    }
}
```

**Enregistrement** dans `AppServiceProvider`:
```php
User::observe(UserObserver::class);
```

### 11. API Resources

⚠️ **Pour les réponses API structurées**:

```php
// app/Http/Resources/AppSettingsResource.php
class AppSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'contact' => [
                'address' => $this->get('adresse'),
                'city' => $this->get('ville'),
                'phone' => $this->get('telephone'),
            ],
            'social' => [
                'facebook' => $this->get('facebook'),
                'linkedin' => $this->get('linkedin'),
            ],
        ];
    }
}
```

### 12. Logs Structurés

⚠️ **Pour le debugging et monitoring**:

```php
use Illuminate\Support\Facades\Log;

// Dans AppSettings::updateWithRequest()
Log::info('App settings updated', [
    'user_id' => auth()->id(),
    'changed_fields' => array_keys($request->only([...])),
    'ip' => $request->ip(),
]);
```

**Configuration** dans `config/logging.php`:
```php
'channels' => [
    'app_settings' => [
        'driver' => 'daily',
        'path' => storage_path('logs/app-settings.log'),
        'level' => 'info',
    ],
],
```

---

## Conclusion

### Forces du Projet

✅ **Architecture solide**:
- Séparation des responsabilités claire
- Pattern cohérents (Services, Repositories, Form Requests)
- Type safety strict

✅ **Sécurité robuste**:
- Multi-couches (middleware, gates, permissions)
- Double authentification
- Headers sécurisés
- Protection XSS/CSRF

✅ **Code propre**:
- PSR-12 compatible (via Pint)
- Nommage explicite
- Documentation inline
- Helpers bien pensés

✅ **Intégration packages**:
- Packages AXN bien intégrés
- Découplage via interfaces
- Extensibilité préservée

### Axes d'Évolution

🔄 **Court terme**:
- Étendre la couverture de tests (parcours 2FA, changement de mot de passe imposé)
- Documenter les règles métier
- Implémenter des logs structurés

🔄 **Moyen terme**:
- Events/Listeners pour découplage
- Jobs pour opérations asynchrones
- API Resources pour les endpoints

🔄 **Long terme**:
- Microservices (si croissance)
- CQRS (si complexité)
- Event Sourcing (si audit poussé)

---

## Ressources

### Documentation Laravel
- [Controllers](https://laravel.com/docs/12.x/controllers)
- [Middleware](https://laravel.com/docs/12.x/middleware)
- [Validation](https://laravel.com/docs/12.x/validation)
- [Service Container](https://laravel.com/docs/12.x/container)

### Packages Clés
- [Spatie MediaLibrary](https://spatie.be/docs/laravel-medialibrary)
- [Spatie Permissions](https://spatie.be/docs/laravel-permission)
- [Laravel Phone](https://github.com/Propaganistas/Laravel-Phone)

### Outils Qualité
- [Laravel Pint](https://laravel.com/docs/12.x/pint)
- [Rector](https://getrector.com/)
- [Pest](https://pestphp.com/)

---

**Fin du document**
*Généré par Claude Code le 2025-10-10*
