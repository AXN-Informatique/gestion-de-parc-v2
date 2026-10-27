<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    public function up(): void
    {
        Permission::create([
            'name' => 'manage app-settings coordonnees',
            'display_name' => 'Réglages application : Gérer les coordonnées',
            'guard_name' => 'web',
        ]);

        Permission::create([
            'name' => 'manage app-settings contacts',
            'display_name' => 'Réglages application : Gérer les réglages de contacts',
            'guard_name' => 'web',
        ]);

        Permission::create([
            'name' => 'manage app-settings informations-societe',
            'display_name' => 'Réglages application : Gérer les informations société',
            'guard_name' => 'web',
        ]);

        Permission::create([
            'name' => 'manage app-settings administration-interface',
            'display_name' => 'Réglages application : Gérer les réglages de l’interface d’administration',
            'guard_name' => 'web',
            'superadministrable' => true,
        ]);
    }

    public function down(): void
    {
        Permission::whereName('manage app-settings coordonnees')->delete();
        Permission::whereName('manage app-settings contacts')->delete();
        Permission::whereName('manage app-settings informations-societe')->delete();
        Permission::whereName('manage app-settings administration-interface')->delete();
    }
};
