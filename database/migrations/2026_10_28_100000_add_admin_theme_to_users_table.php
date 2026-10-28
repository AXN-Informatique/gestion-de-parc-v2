<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thème d'interface choisi par l'utilisateur du back-office (colonne applicative
 * ajoutée à la table `users` créée par axn/laravel-users-access, comme
 * `legacy_intervenant_id`).
 *
 * Nom préfixé (`admin_theme`) : le package emploie déjà la notion de « theme »
 * pour ses vues, un nom nu risquerait une collision future. `NULL` = thème par
 * défaut (Horizon). Chaîne libre et non enum SQL : voir App\Enums\AdminTheme,
 * qui retombe sur Horizon si une valeur retirée subsiste en base.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('admin_theme', 20)->nullable()->after('gravatar');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('admin_theme');
        });
    }
};
