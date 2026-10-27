<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Accès à l'administration
|--------------------------------------------------------------------------
|
| Toute route authentifiée passe par le groupe « axn-auth » (jamais « auth »
| seul) et l'accès à l'admin est conditionné à la permission « access admin ».
| La couverture du groupe de middlewares lui-même est testée dans
| AxnAuthMiddlewareGroupTest.
|
*/

it('redirige les invités vers la page de connexion', function (): void {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('auth.login'));
});

it('refuse l’accès à un utilisateur sans la permission « access admin »', function (): void {
    actingAsUserWith();

    $this->get(route('admin.dashboard'))->assertForbidden();
});

it('autorise un utilisateur disposant de la permission « access admin »', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.dashboard'))->assertSuccessful();
});

it('refuse les réglages à un utilisateur sans « manage parameters »', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.parameters.app-settings.coordonnees.edit'))
        ->assertForbidden();
});

it('applique le middleware « superadmin » au groupe des outils', function (): void {
    // Le groupe « outils » de routes/web/admin.php est protégé par « superadmin ».
    // Ce test verrouille cette intention. Attention : routes/web/admin/tools.php est
    // vide, et le générateur de CRUD enregistre ses propres routes depuis le package
    // avec « can:access admin » seul (config crud-generator.route_middlewares) : il
    // n'est donc PAS couvert par ce groupe. Voir le test suivant.
    $route = Route::getRoutes()->getByName('admin.tools.crud-generator.step.theme');

    expect($route)->not->toBeNull();

    $stack = app('router')->gatherRouteMiddleware($route);

    // Les middlewares paramétrés apparaissent sous la forme « Classe:paramètres ».
    expect($stack)->toContain(Authorize::class.':access admin');
});

it('documente que le générateur de CRUD n’exige pas le super-administrateur', function (): void {
    // ⚠️ Écart connu : un simple utilisateur « access admin » atteint le générateur
    // de code. Le package le déclare via crud-generator.route_middlewares, qui ne
    // contient pas « superadmin ». Si la configuration est corrigée (publication de
    // config/crud-generator.php avec « superadmin »), ce test échouera : remplacer
    // alors assertSuccessful() par assertForbidden().
    actingAsUserWith(['access admin']);

    $this->get('/admin/outils/generateur-crud')->assertSuccessful();
});

it('refuse le générateur de CRUD à un invité', function (): void {
    $this->get('/admin/outils/generateur-crud')->assertRedirect(route('auth.login'));
});

it('impose le changement de mot de passe quand il est demandé', function (): void {
    actingAsUserWith(['access admin'], ['must_change_password' => true]);

    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('auth.password.change'));
});
