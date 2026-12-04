<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thème d'interface choisi par l'utilisateur du back-office (colonne ajoutée à `users`, comme
 * `legacy_intervenant_id`).
 *
 * Nom préfixé (`admin_theme`) : le package emploie déjà « theme » pour ses vues. `NULL` = thème
 * par défaut (Horizon). Chaîne libre et non enum SQL : App\Enums\AdminTheme retombe sur Horizon
 * si une valeur retirée subsiste en base.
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
