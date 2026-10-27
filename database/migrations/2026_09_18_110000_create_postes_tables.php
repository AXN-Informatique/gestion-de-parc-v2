<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Postes de travail des clients et leurs rattachements (écrans, cartes réseau,
 * périphériques, utilisateurs, configuration réseau, imprimantes, licences).
 *
 * Archivage (`deleted_at`) : voir 2026_09_17_100000_create_referentiels_parc_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('postes', function (Blueprint $table): void {
            $table->id();
            // Seule FK réellement obligatoire : 0 ligne à NULL côté legacy.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Toutes les autres colonnes sont nullables : une fiche poste
            // incomplète est un état normal et attendu du legacy — c'est
            // précisément ce que l'indicateur de complétude signale.
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('nom', 50)->nullable();
            // Matériel (legacy `id_processeur_fk`, `frequence_processeur`,
            // `taille_disque_dur`, `taille_memoire`, `nb_slots`, `nb_slots_libres`).
            $table->foreignId('processeur_id')->nullable()->constrained('processeurs')->restrictOnDelete()->restrictOnUpdate();
            $table->string('frequence_processeur', 20)->nullable();
            // Unités explicitées : le legacy les portait seulement dans le libellé
            // du formulaire (« Go », « Mo »).
            $table->integer('capacite_disque_dur_go')->nullable();
            $table->integer('capacite_memoire_mo')->nullable();
            $table->foreignId('type_memoire_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->integer('nombre_emplacements_memoire')->nullable();
            $table->integer('nombre_emplacements_libres')->nullable();
            // Système d'exploitation (legacy `id_os_fk`, `num_serie_os`).
            $table->foreignId('os_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('numero_serie_os', 100)->nullable();
            // Modèle du référentiel (legacy `id_poste_modele_fk`) : porte la marque
            // et le type de poste, donc l'obligation d'écran de la fiche.
            $table->foreignId('modele_poste_id')->nullable()->constrained('modeles_postes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('numero_serie', 100)->nullable();
            $table->date('date_achat')->nullable();
            // Legacy `duree_garantie`, saisie en années à l'écran mais stockée sans
            // unité : l'unité est explicitée ici (mois).
            $table->integer('duree_garantie_mois')->nullable();
            // Chiffrement réversible (cast `encrypted`) : le legacy chiffrait déjà
            // ces deux champs, le support AXN doit pouvoir les relire.
            $table->text('notes')->nullable();
            $table->text('mot_de_passe_bios')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Archiver un poste n'est pas le supprimer : ses rattachements restent
            // en base et réapparaissent tels quels à la restauration. La demande
            // d'intervention qui le cible continue de l'afficher
            // (App\Models\DemandeIntervention::elementable() charge la relation
            // polymorphique avec `withTrashed()`).
            $table->softDeletes();
        });

        // Tables de liaison pures (legacy `t03_09_poste_ecran`,
        // `t03_05_poste_carte`, `t03_13_poste_peripherique`,
        // `t03_02_poste_utilisateur`) : aucune donnée propre, donc ni timestamps
        // ni colonnes d'auteur.
        Schema::create('postes_ecrans', function (Blueprint $table): void {
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('ecran_id')->constrained('ecrans')->cascadeOnDelete();
            $table->primary(['poste_id', 'ecran_id']);
        });

        Schema::create('postes_cartes', function (Blueprint $table): void {
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('carte_id')->constrained('cartes')->cascadeOnDelete();
            $table->primary(['poste_id', 'carte_id']);
        });

        Schema::create('postes_peripheriques', function (Blueprint $table): void {
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('peripherique_id')->constrained('peripheriques')->cascadeOnDelete();
            $table->primary(['poste_id', 'peripherique_id']);
        });

        Schema::create('postes_utilisateurs', function (Blueprint $table): void {
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->primary(['poste_id', 'utilisateur_id']);
        });

        // Configuration réseau d'un poste (legacy `t03_06_poste_protocole`) : ce
        // n'est pas un pivot pur, la ligne porte ses propres données, elle a donc
        // une clé primaire auto-incrémentée, des timestamps et des auteurs.
        Schema::create('postes_protocoles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('protocole_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('adresse_ip', 15)->nullable();
            $table->boolean('dhcp')->default(false);
            $table->string('nom_ordinateur', 50)->nullable();
            $table->string('domaine', 50)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Reprend la contrainte de l'ancienne clé composite
            // (`id_poste_fk`, `id_protocole_fk`) : un protocole au plus par poste.
            $table->unique(['poste_id', 'protocole_id']);
        });

        // Pivot poste ↔ imprimante avec colonnes propres (legacy `t03_10_poste_imprimante`).
        // Son `actif` est une donnée du rattachement (legacy
        // `t03_10_poste_imprimante.actif`), pas un indicateur d'archivage.
        Schema::create('postes_imprimantes', function (Blueprint $table): void {
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('imprimante_id')->constrained('imprimantes')->cascadeOnDelete();
            $table->boolean('est_locale')->default(false);
            $table->boolean('actif')->default(true);
            $table->primary(['poste_id', 'imprimante_id']);
        });

        // Table de liaison pure poste ↔ licence logicielle du client (legacy
        // `t03_08_poste_logiciel`). Elle rend vérifiable le critère « au moins un
        // logiciel installé » de `Poste::ficheComplete()`.
        Schema::create('postes_clients_logiciels', function (Blueprint $table): void {
            $table->foreignId('poste_id')->constrained('postes')->cascadeOnDelete();
            $table->foreignId('client_logiciel_id')->constrained('clients_logiciels')->cascadeOnDelete();
            $table->primary(['poste_id', 'client_logiciel_id']);
        });
    }
};
