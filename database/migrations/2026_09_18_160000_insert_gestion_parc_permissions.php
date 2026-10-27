<?php

declare(strict_types=1);

use Axn\UsersAccess\Models\Permission;
use Axn\UsersAccess\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permissions de la gestion de parc.
 *
 * `manage app-settings gestion-parc` complète les permissions d'onglets de
 * 2025_10_10_095541_add_app_settings_tab_permissions : l'onglet
 * (GestionParcController, routes/web/admin/parameters/app-settings.php) protège
 * ses routes avec `->can('manage app-settings gestion-parc')`.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            // Reset cached roles and permissions
            app()['cache']->forget('spatie.permission.cache');

            $admin = Role::where('name', 'admin')->first();

            $admin?->givePermissionTo(Permission::create([
                'name' => 'manage clients',
                'display_name' => 'Clients : Gérer les clients',
            ]));

            $admin?->givePermissionTo(Permission::create([
                'name' => 'view license keys',
                'display_name' => 'Clients : Voir les clés de licence logicielle en clair',
            ]));

            Permission::create([
                'name' => 'manage app-settings gestion-parc',
                'display_name' => 'Réglages application : Gérer les réglages de gestion de parc',
                'guard_name' => 'web',
            ]);
        });
    }

    public function down(): void
    {
        app()['cache']->forget('spatie.permission.cache');

        Permission::whereIn('name', [
            'manage clients',
            'view license keys',
            'manage app-settings gestion-parc',
        ])->delete();
    }
};
