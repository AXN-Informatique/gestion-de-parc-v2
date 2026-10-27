<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Clients et leur organisation interne : services, sites (établissements) et
 * annuaire des utilisateurs de postes.
 *
 * Archivage (`deleted_at`) : voir 2026_09_17_100000_create_referentiels_parc_tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('code_prospect')->nullable();
            $table->string('raison_sociale', 100)->nullable();
            $table->string('adresse', 100)->nullable();
            $table->string('code_postal', 5)->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('telephone', 10)->nullable();
            $table->string('fax', 10)->nullable();
            $table->string('email', 100)->nullable();
            // Legacy `site` : site internet du client, à ne pas confondre avec
            // l'entité Site (établissement géographique, table `sites`).
            $table->string('site_web', 100)->nullable();
            // Compte extranet « utilisateur » partagé par l'entreprise cliente
            // (legacy `app_login`/`app_password`). Décision de phase : on reste
            // sur 2 comptes partagés par client, portés par cette table.
            $table->string('identifiant_connexion', 20)->nullable()->unique();
            $table->string('mot_de_passe')->nullable();
            // Legacy `client_complexe` : le client dispose en plus d'un compte
            // « administrateur client ».
            $table->boolean('est_complexe')->default(false);
            $table->string('email_administrateur', 100)->nullable();
            $table->string('identifiant_connexion_administrateur', 20)->nullable()->unique();
            $table->string('mot_de_passe_administrateur')->nullable();
            $table->date('date_creation')->nullable();
            // Legacy `id_tech_validation` : intervenant AXN ayant validé la
            // gestion de parc du client. Les intervenants AXN sont désormais de
            // simples `users` (axn/laravel-users-access).
            $table->foreignId('intervenant_validateur_id')->nullable()->constrained('users');
            $table->date('date_validation')->nullable();
            $table->string('email_complementaire')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Côté extranet, la recherche d'identifiants de
            // App\Http\Requests\EspaceClient\LoginRequest passe par `Client::query()`,
            // donc par le scope global d'archivage : un client archivé ne peut plus
            // se connecter.
            $table->softDeletes();
        });

        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            // Legacy `t12_service.id_client_fk` : colonne nullable au schéma mais
            // jamais nulle en données (0 ligne sur 1342) — durcie en NOT NULL.
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('nom', 50)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('sites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Legacy `nom_site` : NOT NULL DEFAULT '', repris tel quel.
            $table->string('nom', 100)->default('');
            $table->string('adresse', 100)->nullable();
            // Legacy `cp` était un `int`, ce qui tronque le zéro initial des codes
            // postaux français (« 01000 » stocké 1000). Le défaut n'est pas corrigé
            // à l'import (zéro-padding non fiable sans certitude que tous les sites
            // sont français) mais n'est plus aggravé pour les saisies futures.
            $table->string('code_postal', 10)->nullable();
            $table->string('ville', 100)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Un site archivé reste couvert par les contrats de maintenance
            // existants (`contrat_maintenance_site`) et affiché sur leur fiche
            // (RT-4d) ; il n'est simplement plus proposé à l'ajout.
            $table->softDeletes();
        });

        Schema::create('utilisateurs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            // Legacy `id_service_fk` : 100 % des lignes sont à NULL (fonctionnalité
            // quasi jamais utilisée), la colonne reste donc nullable.
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('nom', 50)->nullable();
            $table->string('prenom', 50)->nullable();
            $table->string('telephone', 10)->nullable();
            $table->string('fax', 10)->nullable();
            // Contact professionnel courant (legacy `mail`).
            $table->string('email', 100)->nullable();
            // Identifiant de session Windows/poste : texte simple, le legacy ne
            // l'a jamais chiffré (juste masqué à l'affichage en lecture seule).
            $table->string('identifiant_session', 50)->nullable();
            // Mot de passe de session : chiffrement réversible (cast `encrypted`),
            // le support AXN doit pouvoir le relire — c'est lui que le legacy chiffrait.
            $table->text('mot_de_passe_session')->nullable();
            // Compte de messagerie (legacy bloc « Compte de messagerie »).
            $table->string('email_messagerie', 250)->nullable();
            // Identifiant de messagerie : texte simple, jamais chiffré côté legacy non plus.
            $table->string('identifiant_messagerie', 250)->nullable();
            $table->text('mot_de_passe_messagerie')->nullable();
            $table->text('alias_messagerie')->nullable();
            $table->text('redirections_messagerie')->nullable();
            $table->text('notes')->nullable();
            $table->text('notes_messagerie')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            // Un utilisateur archivé reste rattaché aux postes existants
            // (`postes_utilisateurs`) et coché sur leur fiche (RT-4d) ; il n'est
            // simplement plus proposé à l'ajout.
            $table->softDeletes();
        });
    }
};
