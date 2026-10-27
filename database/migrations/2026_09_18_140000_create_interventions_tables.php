<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demandes d'intervention (« tâches ») des clients, comptes-rendus
 * d'intervention et temps passés par les intervenants AXN.
 *
 * Archivage (`deleted_at`) : voir 2026_09_17_100000_create_referentiels_parc_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Référentiel « Objets de compte-rendu » propre à chaque client (legacy
        // `t19_objets_compte_rendu`, 5 lignes) : catégorisation libre, définie
        // par client, proposée dans le formulaire de compte-rendu d'intervention
        // (legacy `clt_objets_compte_rendu.php`).
        //
        // C'est un référentiel *client*, pas un référentiel global : il suit donc
        // le patron de `services`/`sites` (rattachement au client + archivage),
        // pas celui des tables de `Parametres`.
        Schema::create('objets_compte_rendu', function (Blueprint $table): void {
            $table->id();

            // Legacy `id_client_fk` en NOT NULL, avec suppression en cascade :
            // un objet de compte-rendu n'existe que dans le périmètre d'un client.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            // Legacy `designation` (varchar(255) NOT NULL), seul champ saisi et
            // seul contrôle du legacy (côté JS : « Merci de saisir la désignation »).
            $table->string('libelle', 255);

            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');

            // Remplace le legacy `t19_actif`. La FK `RESTRICT` posée par
            // `interventions.objet_compte_rendu_id` garde tout son sens :
            // l'archivage ne supprime pas la ligne, un compte-rendu existant
            // continue d'afficher son objet (RT-4d), qui cesse seulement d'être
            // proposé à la saisie.
            $table->softDeletes();

            // Reprend la contrainte legacy `uq_id_client_fk_designation`.
            $table->unique(['client_id', 'libelle']);
        });

        // Demande d'intervention émise par un client, dite « tâche » côté legacy
        // (`t95_demande_intervention`, 46021 lignes). C'est la fiche pivot du
        // domaine : elle porte le besoin, les interventions (comptes-rendus) qui
        // y répondent sont dans `interventions`.
        //
        // Les fichiers joints (legacy `t95_01_fichiers_joints` + répertoire
        // physique `_demande_intervention_fichier/`) n'ont PAS de table dédiée :
        // ils passent par spatie/laravel-medialibrary (collection
        // `fichiers-joints` du modèle DemandeIntervention), même patron qu'en
        // Phase 6 pour les procédures.
        Schema::create('demandes_interventions', function (Blueprint $table): void {
            $table->id();

            // Legacy `id_client_fk` nullable au schéma, mais vérifié sur les
            // données réelles : 0 ligne sur 46021 sans client. La colonne est donc
            // obligatoire ici — une demande sans client n'a aucun sens métier
            // (tout le legacy la filtre par `$SQL_WhereClient`).
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            $table->string('titre', 205)->nullable();

            // Legacy `num_tache_client` : numérotation incrémentale PAR CLIENT
            // (MAX+1 sur les demandes du client), pas un identifiant global.
            $table->integer('numero_ticket_client')->nullable();

            // Remplace les 4 FK nullables mutuellement exclusives du legacy
            // (`id_poste_fk`, `id_imprimante_fk`, `id_element_reseau_fk`,
            // `id_element_telecom_fk`) par une relation polymorphique : une
            // demande porte sur zéro ou un élément du parc, jamais plusieurs
            // (vérifié sur les données réelles : 0 ligne avec deux FK renseignées).
            //
            // `elementable_type` stocke le nom de classe complet du modèle : le
            // projet n'utilise pas de morphMap (aucun `Relation::enforceMorphMap`
            // dans AppServiceProvider ni bootstrap/app.php), on ne l'introduit pas
            // pour ce seul domaine.
            $table->nullableMorphs('elementable');

            $table->date('date_demande')->nullable();

            // Legacy `demandeur` : texte libre saisi par le client, pas une FK
            // vers l'annuaire `utilisateurs`.
            $table->string('nom_demandeur', 50)->nullable();

            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();

            $table->string('numero_affaire', 100)->nullable();

            // `lieu_intervention` et `site_geographique` sont deux champs texte
            // distincts du legacy, au recouvrement apparent. Ils sont repris tels
            // quels : les fusionner serait une décision métier, pas une migration.
            $table->string('lieu_intervention', 250)->nullable();
            $table->string('site_geographique', 250)->nullable();

            // Legacy `probleme` (NOT NULL DEFAULT '') : niveau de criticité, en
            // vocabulaire fermé (Mineur / Majeur / Bloquant / Préventif).
            $table->string('objet', 50)->default('');

            // Legacy `description_tache`.
            $table->text('description')->nullable();

            // Legacy `validation_adm_client` (int, 3 valeurs), porté par un
            // booléen nullable à trois états :
            //  - `NULL`  = demande non lue par l'administrateur client (legacy 0) ;
            //  - `true`  = validée (legacy 1) ;
            //  - `false` = refusée (legacy 2, 171 lignes sur 46021), doublée comme
            //              dans le legacy par l'état « Annulé interne »
            //              (`id_annule_interne` sur `id_etat_fk`, cf. clt_tache.php)
            //              quand la demande n'a pas encore d'état AXN.
            $table->boolean('validee_par_administrateur')->nullable();

            // Legacy `demandeur_axn` : texte libre côté AXN, pas une FK.
            $table->string('demandeur_axn', 250)->nullable();

            // Legacy `temps_total` (TIME) : total de la demande, converti en
            // entier minutes à l'import (TIME_TO_SEC/60). Le type TIME MySQL
            // sature à 838:59:59 et fait de l'arithmétique horaire, pas de
            // l'arithmétique de durée — bug latent sur les cumuls.
            //
            // Contrairement à `interventions` (où le total devient un accessor,
            // cf. Intervention::dureeTotaleMinutes()), ce total-ci reste stocké :
            // c'est l'agrégat de toutes les interventions de la demande, y compris
            // les régularisations négatives saisies au fil de l'eau.
            $table->integer('duree_totale_minutes')->default(0);

            // Item de la famille `etat_tache` de la table générique `listes`
            // (nom de colonne contractuel, réservé par FamilleListe::references()).
            $table->foreignId('etat_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();

            // Le legacy n'a pas d'auteur sur cette table ; AuthorableTrait est
            // appliqué par cohérence avec le reste du projet. Comme en Phase 6,
            // les lignes reprises restent à NULL : le personnel AXN
            // (`t98_intervenant`) n'est importé dans `users` par aucune phase.
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');

            // Reprend la contrainte legacy
            // `t95_unicite_id_client_fk_num_tache_client`.
            $table->unique(['client_id', 'numero_ticket_client']);
        });

        // Compte-rendu d'intervention rattaché à une demande (legacy
        // `t96_intervention`, 54466 lignes). Une demande en compte zéro à N,
        // numérotés séquentiellement en son sein.
        //
        // Fichiers joints (legacy `t96_01_fichiers_joints` + répertoire physique
        // `_intervention_fichier/`) : collection media Spatie sur le modèle
        // Intervention, pas de table dédiée (même patron que les procédures).
        Schema::create('interventions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('demande_intervention_id')->constrained('demandes_interventions')->cascadeOnDelete();

            // Legacy `num_intervention_demande` : numérotation incrémentale PAR
            // DEMANDE (MAX+1 sur les interventions de la demande).
            $table->integer('numero_sequence')->nullable();

            $table->date('date_realisation')->nullable();

            // Legacy `sujet` (varchar(20)) : catégorie principale en vocabulaire
            // fermé (Matériel / Réseau / Logiciel / Utilisateur), qui coexiste avec
            // les trois booléens ci-dessous (sous-catégories cumulables) — ce n'est
            // pas une redondance, les deux niveaux sont saisis séparément.
            $table->string('sujet', 20)->nullable();

            // Legacy `sujet_install` / `sujet_maintenance` / `sujet_formation`
            // (int NOT NULL DEFAULT 0, utilisés en booléens).
            $table->boolean('est_installation')->default(false);
            $table->boolean('est_maintenance')->default(false);
            $table->boolean('est_formation')->default(false);

            // Licence logicielle du client concernée, renseignée quand le sujet
            // est « Logiciel » (legacy `id_client_logiciel_fk`).
            $table->foreignId('client_logiciel_id')->nullable()->constrained('clients_logiciels')->nullOnDelete();

            // Référentiel client d'objets de compte-rendu : RESTRICT comme les
            // autres références de référentiel du projet (Phase 1), la ligne ne
            // doit pas disparaître sous un compte-rendu déjà rédigé.
            $table->foreignId('objet_compte_rendu_id')->nullable()->constrained('objets_compte_rendu')->restrictOnDelete()->restrictOnUpdate();

            $table->text('compte_rendu')->nullable();

            // Legacy `temps_trajet` (TIME) → entier minutes. C'est une valeur
            // saisie, pas dérivée : elle entre dans le total calculé par
            // Intervention::dureeTotaleMinutes(), aux côtés des temps par
            // intervenant. Le legacy `temps_intervention` (total) n'est donc PAS
            // repris en colonne — c'est un accessor, même principe que
            // Poste::ficheComplete() en Phase 3 (plus de risque de désynchronisation).
            $table->integer('duree_trajet_minutes')->default(0);

            // Legacy `pieces_vente`.
            $table->string('pieces_vendues', 250)->nullable();

            // Legacy `commentaire_axn` : note interne, jamais affichée au client.
            $table->text('commentaire_interne')->nullable();

            // Legacy `date_mail` / `destinataires_mail` : historique du dernier
            // envoi de la fiche par e-mail (renseigné par `clt_tache_mail.php`).
            //
            // Déclarés NOT NULL côté legacy, mais nullables ici : vérifié sur les
            // données réelles, 50670 lignes sur 54466 portent la zero-date
            // '0000-00-00' et une chaîne vide (contradiction schéma/données
            // héritée d'un sql_mode non strict). Durcir au-delà de la réalité des
            // données rendrait l'import impossible sans inventer des valeurs.
            $table->date('date_envoi_mail')->nullable();
            $table->text('destinataires_mail')->nullable();

            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();

            // Legacy `id_cm_fk` vers `t90_contrat_maintenance` (id préservés à
            // l'identique par l'import). `nullOnDelete` et non `cascade` : la
            // disparition d'un contrat ne doit jamais emporter les comptes-rendus
            // d'intervention correspondants, qui restent la trace du travail
            // réellement effectué.
            $table->foreignId('contrat_maintenance_id')->nullable()->constrained('contrats_maintenance')->nullOnDelete();

            // Legacy `hors_decompte_cm` (enum('0','1')) : intervention explicitement
            // sortie du décompte du contrat de maintenance.
            $table->boolean('hors_decompte_contrat_maintenance')->default(false);

            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');

            // Reprend la contrainte legacy
            // `t96_unicite_id_demande_tache_fk_num_intervention`.
            $table->unique(['demande_intervention_id', 'numero_sequence']);
        });

        // Temps passé par un intervenant AXN sur une intervention (legacy
        // `t97_intervenant_tache`, 58343 lignes). Ce n'est pas un pivot pur : la
        // ligne porte ses propres données (temps bureau et temps site, saisis
        // séparément), elle a donc une clé primaire auto-incrémentée — même
        // traitement que `postes_protocoles` en Phase 3.
        Schema::create('intervenants_interventions', function (Blueprint $table): void {
            $table->id();

            // Legacy `id_intervenant_fk` vers `t98_intervenant` (106 membres du
            // personnel AXN). Aucune phase n'importe ce personnel dans `users`
            // (même limite déjà documentée pour `clients.intervenant_validateur_id`
            // en Phase 2 et pour `created_by`/`updated_by` en Phase 6) : la colonne
            // est nullable et reste à NULL sur toutes les lignes reprises.
            //
            // Les lignes sont importées malgré tout : les durées restent des
            // données réelles, indispensables au calcul de
            // Intervention::dureeTotaleMinutes(). Seul le rattachement nominatif
            // est perdu, jusqu'à ce qu'une phase importe `t98_intervenant`.
            $table->foreignId('intervenant_id')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('intervention_id')->constrained('interventions')->cascadeOnDelete();

            // Legacy `temps_intervention_bureau` / `temps_intervention_site`
            // (TIME) → entiers minutes. Les valeurs négatives sont légitimes
            // (régularisations : le legacy gère explicitement un préfixe « - »),
            // d'où un entier signé et non un unsigned.
            $table->integer('duree_bureau_minutes')->default(0);
            $table->integer('duree_site_minutes')->default(0);

            // Pas de `created_by`/`updated_by` ici, contrairement aux autres
            // tables du domaine : c'est une ligne de saisie de temps rattachée à
            // une personne, pas une ressource éditée pour elle-même. L'auteur
            // pertinent est déjà l'intervenant porté par `intervenant_id`, et
            // l'intervention parente porte, elle, ses auteurs. Les timestamps
            // sont conservés (traçabilité de la saisie).
            $table->timestamps();
        });
    }
};
