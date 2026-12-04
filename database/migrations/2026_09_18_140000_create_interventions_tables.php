<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demandes d'intervention (« tâches ») des clients, comptes-rendus d'intervention et temps
 * passés par les intervenants AXN.
 *
 * Archivage (`deleted_at`) : voir 2026_09_17_100000_create_referentiels_parc_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Référentiel « Objets de compte-rendu » propre à chaque client (legacy `t19_objets_compte_rendu`),
        // proposé dans le compte-rendu (legacy `clt_objets_compte_rendu.php`). Référentiel client, pas global :
        // patron de `services`/`sites` (client + archivage), pas celui des tables de `Parametres`.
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

            // Remplace le legacy `t19_actif`. La FK `RESTRICT` de `interventions.objet_compte_rendu_id` reste
            // pertinente : l'archivage garde la ligne, l'objet cesse seulement d'être proposé (RT-4d).
            $table->softDeletes();

            // Reprend la contrainte legacy `uq_id_client_fk_designation`.
            $table->unique(['client_id', 'libelle']);
        });

        // Demande d'intervention émise par un client, dite « tâche » côté legacy (`t95_demande_intervention`).
        // Fiche pivot du domaine : les comptes-rendus qui y répondent sont dans `interventions`.
        //
        // Fichiers joints (legacy `t95_01_fichiers_joints`) : collection media Spatie `fichiers-joints` de
        // DemandeIntervention, pas de table dédiée (comme les procédures en Phase 6).
        Schema::create('demandes_interventions', function (Blueprint $table): void {
            $table->id();

            // Legacy `id_client_fk` nullable, mais 0 ligne sans client : colonne obligatoire ici (le legacy
            // filtre tout par `$SQL_WhereClient`).
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();

            $table->string('titre', 205)->nullable();

            // Legacy `num_tache_client` : numérotation incrémentale PAR CLIENT
            // (MAX+1 sur les demandes du client), pas un identifiant global.
            $table->integer('numero_ticket_client')->nullable();

            // Remplace les 4 FK nullables exclusives du legacy (`id_poste_fk`, `id_imprimante_fk`,
            // `id_element_reseau_fk`, `id_element_telecom_fk`) par une relation polymorphique : zéro ou un
            // élément du parc par demande (vérifié : jamais deux FK renseignées).
            //
            // `elementable_type` stocke le nom de classe complet : le projet n'utilise pas de morphMap.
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

            // Legacy `validation_adm_client` (int, 3 valeurs), porté par un booléen nullable à trois états :
            //  - `NULL`  = non lue par l'administrateur client (legacy 0) ;
            //  - `true`  = validée (legacy 1) ;
            //  - `false` = refusée (legacy 2), doublée dans le legacy par l'état « Annulé interne »
            //              (`id_annule_interne` sur `id_etat_fk`, cf. clt_tache.php) sans état AXN.
            $table->boolean('validee_par_administrateur')->nullable();

            // Legacy `demandeur_axn` : texte libre côté AXN, pas une FK.
            $table->string('demandeur_axn', 250)->nullable();

            // Legacy `temps_total` (TIME) : converti en minutes à l'import (TIME sature à 838:59:59).
            // Contrairement à `interventions` (accessor, cf. Intervention::dureeTotaleMinutes()), ce total reste
            // stocké : agrégat de toutes les interventions, régularisations négatives comprises.
            $table->integer('duree_totale_minutes')->default(0);

            // Item de la famille `etat_tache` de la table générique `listes`
            // (nom de colonne contractuel, réservé par FamilleListe::references()).
            $table->foreignId('etat_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();

            // Le legacy n'a pas d'auteur ici ; AuthorableTrait est appliqué par cohérence. Les lignes reprises
            // restent à NULL (personnel AXN `t98_intervenant` non importé dans `users`).
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');

            // Reprend la contrainte legacy
            // `t95_unicite_id_client_fk_num_tache_client`.
            $table->unique(['client_id', 'numero_ticket_client']);
        });

        // Compte-rendu d'intervention rattaché à une demande (legacy `t96_intervention`), numérotés
        // séquentiellement dans la demande. Fichiers joints (legacy `t96_01_fichiers_joints`) : collection
        // media Spatie sur Intervention, pas de table dédiée.
        Schema::create('interventions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('demande_intervention_id')->constrained('demandes_interventions')->cascadeOnDelete();

            // Legacy `num_intervention_demande` : numérotation incrémentale PAR
            // DEMANDE (MAX+1 sur les interventions de la demande).
            $table->integer('numero_sequence')->nullable();

            $table->date('date_realisation')->nullable();

            // Legacy `sujet` (varchar(20)) : catégorie principale en vocabulaire fermé (Matériel / Réseau /
            // Logiciel / Utilisateur), distincte des trois booléens ci-dessous (sous-catégories cumulables).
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

            // Legacy `temps_trajet` (TIME) → minutes. Valeur saisie, qui entre dans le total calculé par
            // Intervention::dureeTotaleMinutes(). Le legacy `temps_intervention` (total) n'est pas repris :
            // c'est un accessor, comme Poste::ficheComplete().
            $table->integer('duree_trajet_minutes')->default(0);

            // Legacy `pieces_vente`.
            $table->string('pieces_vendues', 250)->nullable();

            // Legacy `commentaire_axn` : note interne, jamais affichée au client.
            $table->text('commentaire_interne')->nullable();

            // Legacy `date_mail` / `destinataires_mail` : dernier envoi de la fiche par e-mail (`clt_tache_mail.php`).
            //
            // NOT NULL côté legacy, nullables ici : 50670 lignes sur 54466 portent la zero-date '0000-00-00'
            // et une chaîne vide (sql_mode non strict). Durcir rendrait l'import impossible.
            $table->date('date_envoi_mail')->nullable();
            $table->text('destinataires_mail')->nullable();

            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();

            // Legacy `id_cm_fk` vers `t90_contrat_maintenance` (id préservés). `nullOnDelete` et non `cascade` :
            // supprimer un contrat n'emporte pas les comptes-rendus, trace du travail effectué.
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

        // Temps passé par un intervenant AXN sur une intervention (legacy `t97_intervenant_tache`). Pas un
        // pivot pur (temps bureau et site propres) : clé primaire auto-incrémentée, comme `postes_protocoles`.
        Schema::create('intervenants_interventions', function (Blueprint $table): void {
            $table->id();

            // Legacy `id_intervenant_fk` vers `t98_intervenant`. Colonne nullable, à NULL sur les lignes reprises
            // tant que le personnel AXN n'est pas importé dans `users`.
            //
            // Les lignes sont importées malgré tout : les durées servent à Intervention::dureeTotaleMinutes().
            $table->foreignId('intervenant_id')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('intervention_id')->constrained('interventions')->cascadeOnDelete();

            // Legacy `temps_intervention_bureau` / `temps_intervention_site` (TIME) → minutes. Valeurs négatives
            // légitimes (régularisations) : entier signé.
            $table->integer('duree_bureau_minutes')->default(0);
            $table->integer('duree_site_minutes')->default(0);

            // Pas de `created_by`/`updated_by` : ligne de saisie de temps, dont l'auteur est `intervenant_id`
            // (l'intervention parente porte ses auteurs). Timestamps conservés.
            $table->timestamps();
        });
    }
};
