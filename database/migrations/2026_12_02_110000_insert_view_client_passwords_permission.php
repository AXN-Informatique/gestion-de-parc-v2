<?php

declare(strict_types=1);

use Axn\UsersAccess\Models\Permission;
use Axn\UsersAccess\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Affichage en clair des mots de passe extranet d'un client (onglet « Accès
 * extranet » de la fiche), sur le modèle de `view license keys`.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            app()['cache']->forget('spatie.permission.cache');

            Role::where('name', 'admin')->first()?->givePermissionTo(Permission::create([
                'name' => 'view client passwords',
                'display_name' => 'Clients : Voir les mots de passe extranet en clair',
            ]));
        });
    }

    public function down(): void
    {
        app()['cache']->forget('spatie.permission.cache');

        Permission::where('name', 'view client passwords')->delete();
    }
};
