<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Archivage (soft delete) des demandes d'intervention : le module « Demandes
 * d'intervention » transverse permet de retirer une demande des listes sans la
 * supprimer, ni ses comptes-rendus et fichiers joints.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes_interventions', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('demandes_interventions', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};
