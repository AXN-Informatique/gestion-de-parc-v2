<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Référentiels globaux de la gestion de parc, communs à tous les clients.
 *
 * Archivage : les tables éditables portent `deleted_at` (« soft delete »),
 * conformément au pattern « archivable » du générateur de CRUD AXN, qui documente
 * `archivable` comme l'alternative à `activatable`. Il remplace l'indicateur
 * `actif` 0/1 du legacy ; les commandes d'import dérivent la date d'archivage des
 * lignes inactives de leur `updated_at` (seule approximation disponible, le
 * legacy ne datant pas la désactivation).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listes', function (Blueprint $table): void {
            $table->id();
            $table->string('famille', 100)->index();
            $table->string('code', 50)->nullable();
            $table->string('libelle', 255);
            $table->integer('ordre')->default(0);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->unique(['famille', 'code']);
        });

        Schema::create('processeurs', function (Blueprint $table): void {
            $table->id();
            $table->string('nom', 100);
            $table->boolean('compatible_windows_11')->default(false);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('cartes', function (Blueprint $table): void {
            $table->id();
            $table->string('nom', 100);
            $table->string('debit', 20)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('ecrans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marque_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('modele', 50)->nullable();
            $table->string('taille', 20)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('peripheriques', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('type_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('marque_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->text('caracteristiques')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('modeles_imprimantes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marque_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('modele', 100)->nullable();
            $table->foreignId('technologie_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->boolean('couleur')->default(false);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });

        Schema::create('modeles_postes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marque_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('type_poste_id')->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('modele', 100)->default('');
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->unique(['marque_id', 'type_poste_id', 'modele'], 'marque_type_modele');
        });

        Schema::create('types_postes_avec_ecran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('type_poste_id')->unique()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
        });

        // Catalogue global des logiciels (legacy `t08_logiciel`), commun à tous
        // les clients : ce n'est pas une licence, mais l'entrée de référentiel à
        // laquelle une licence client (`clients_logiciels`) se rattache.
        Schema::create('logiciels', function (Blueprint $table): void {
            $table->id();
            // Éditeur — item de la famille `editeur_logiciel` (legacy
            // `id_editeur_fk`). Seule FK nullable du référentiel : 264 lignes
            // sans éditeur en base, c'est un état fonctionnel normal.
            $table->foreignId('editeur_id')->nullable()->constrained('listes')->restrictOnDelete()->restrictOnUpdate();
            $table->string('nom', 100);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->softDeletes();
        });
    }
};
