<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index des colonnes de date filtrées ou triées sur les deux plus grosses tables
 * (~50 000 demandes, ~58 000 interventions), qui n'avaient que leurs index de clés étrangères.
 *
 * - `date_demande` : tri par défaut des listings de demandes, filtre de l'export des heures ;
 *   en composite avec `client_id` pour les listings scopés sur un client.
 * - `created_at` : statistiques mensuelles du tableau de bord.
 * - `date_realisation` : filtre de l'export des heures, tri des fiches ; en composite avec
 *   `contrat_maintenance_id` pour la synthèse mensuelle d'un contrat.
 *
 * `contrats_maintenance` (~1 000 lignes) n'en a pas besoin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes_interventions', function (Blueprint $table): void {
            $table->index('date_demande');
            $table->index(['client_id', 'date_demande']);
            $table->index('created_at');
        });

        Schema::table('interventions', function (Blueprint $table): void {
            $table->index('date_realisation');
            $table->index(['contrat_maintenance_id', 'date_realisation']);
        });
    }

    public function down(): void
    {
        Schema::table('demandes_interventions', function (Blueprint $table): void {
            $table->dropIndex(['date_demande']);
            $table->dropIndex(['client_id', 'date_demande']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('interventions', function (Blueprint $table): void {
            $table->dropIndex(['date_realisation']);
            $table->dropIndex(['contrat_maintenance_id', 'date_realisation']);
        });
    }
};
