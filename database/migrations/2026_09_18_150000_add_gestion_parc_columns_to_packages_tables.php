<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Colonnes applicatives ajoutées aux tables créées par les packages AXN
 * (axn/laravel-users-access, axn/laravel-authentication-logs).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Correspondance legacy `t98_intervenant.id_intervenant` -> `users.id` : les id legacy ne peuvent pas
        // être préservés ici (les premiers id sont pris par les comptes de axn/laravel-users-access).
        // Nullable : les comptes non issus de l'import n'ont pas de correspondance ; l'index unique accepte
        // plusieurs `NULL` en MySQL.
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('legacy_intervenant_id')->nullable()->unique()->after('id');
        });

        // Journal de connexion de l'extranet client (package axn/laravel-authentication-logs, morph vers
        // App\Models\Client). Un client porte deux comptes (« utilisateur » et « administrateur »), que le
        // morph seul ne distingue pas : l'identifiant saisi est enregistré ici après authentification
        // (App\Http\Requests\EspaceClient\LoginRequest). NULL pour le guard par défaut (intervenants AXN).
        Schema::table('authentication_logs', function (Blueprint $table): void {
            $table->string('identifiant_connexion')->nullable()->after('authenticatable_id');
        });
    }

    public function down(): void
    {
        Schema::table('authentication_logs', function (Blueprint $table): void {
            $table->dropColumn('identifiant_connexion');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['legacy_intervenant_id']);
            $table->dropColumn('legacy_intervenant_id');
        });
    }
};
