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
        // Correspondance legacy `t98_intervenant.id_intervenant` -> `users.id`,
        // nécessaire car les id legacy ne peuvent pas être préservés à l'identique
        // ici (contrairement au reste du projet) : les premiers id sont déjà pris
        // par les comptes créés par axn/laravel-users-access.
        //
        // Nullable : les comptes non issus de l'import n'ont pas de correspondance
        // legacy. Un index unique autorise plusieurs `NULL` en MySQL, donc ça ne
        // les empêche pas de coexister.
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedInteger('legacy_intervenant_id')->nullable()->unique()->after('id');
        });

        // Journal de connexion de l'extranet client : le journal lui-même est
        // celui du package axn/laravel-authentication-logs, qui relie chaque
        // ligne à l'entité authentifiée (ici App\Models\Client) — mais un client
        // porte deux comptes distincts sur la même ligne (« utilisateur » et
        // « administrateur », cf. App\Models\Client), et le morph seul ne permet
        // donc pas de savoir lequel des deux a servi.
        //
        // L'identifiant réellement saisi est enregistré ici, à l'issue de
        // l'authentification (App\Http\Requests\EspaceClient\LoginRequest). La
        // colonne reste NULL pour les connexions du guard par défaut
        // (intervenants AXN), où l'identifiant est déjà déductible du compte.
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
