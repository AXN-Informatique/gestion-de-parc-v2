<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Les tests « Feature » utilisent la TestCase de l'application et repartent
| d'une base migrée à chaque test. Les tests « Unit » restent volontairement
| sans base ni conteneur applicatif : ils doivent pouvoir tourner isolément.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Fonctions
|--------------------------------------------------------------------------
|
| Raccourcis d'authentification. Les attributs par défaut (utilisateur actif,
| sans changement de mot de passe imposé) viennent de la UserFactory.
|
*/

/**
 * Crée un utilisateur disposant des permissions données, puis l'authentifie.
 *
 * @param  array<int, string>  $permissions
 * @param  array<string, mixed>  $attributes
 */
function actingAsUserWith(array $permissions = [], array $attributes = []): User
{
    $user = User::factory()->create($attributes);

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    test()->actingAs($user);

    return $user;
}

/**
 * Crée un super-administrateur, puis l'authentifie.
 *
 * @param  array<string, mixed>  $attributes
 */
function actingAsSuperAdmin(array $attributes = []): User
{
    $user = User::factory()->superAdmin()->create($attributes);

    test()->actingAs($user);

    return $user;
}
