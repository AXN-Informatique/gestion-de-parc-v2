<?php

declare(strict_types=1);

use AlbertoArena\Truss\Http\Middleware\Authorize;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;

/*
|--------------------------------------------------------------------------
| Accès au visualiseur de schéma (albertoarena/laravel-truss)
|--------------------------------------------------------------------------
|
| Truss est un outil de développement (« require-dev ») : il n'est pas installé
| en production. Il enregistre ses propres routes depuis le package, en dehors
| du groupe « axn-auth » — d'où la clé « middleware » de config/truss.php, qui
| l'ajoute à sa pile. C'est cette pile qui protège l'accès.
|
| L'application ne définit volontairement pas de gate « viewTruss » : le package
| ne la consulte jamais en local, l'environnement de travail, ce qui en ferait un
| garde décoratif. Hors local, sa gate par défaut ne laisse passer que les
| adresses de « truss.authorization.allowed_emails » — vide, donc fail-closed.
|
| « truss.enabled » vaut false hors local : chaque test qui attend un accès
| l'active explicitement, sinon le middleware renvoie 404 avant tout le reste.
|
*/

beforeEach(function (): void {
    config()->set('truss.enabled', true);
});

it('ne définit pas de gate applicative et retombe sur le fail-closed du package', function (): void {
    // La gate embarquée n'admet que « truss.authorization.allowed_emails », que
    // l'application ne renseigne pas : personne ne passe hors local, pas même un
    // super-administrateur. Ce test documente ce choix — s'il échoue, c'est
    // qu'une gate « viewTruss » a été réintroduite quelque part.
    $superAdmin = User::factory()->superAdmin()->create();

    expect(config('truss.authorization.allowed_emails'))->toBe([])
        ->and(Gate::forUser($superAdmin)->allows('viewTruss'))->toBeFalse();
});

it('applique le groupe « axn-auth » aux routes du package', function (): void {
    // Le package n'applique que « web » par défaut, ce qui laisserait ses routes
    // ouvertes aux invités en local (son Authorize ignore la gate dans cet
    // environnement). config/truss.php ajoute « axn-auth » : ce test verrouille
    // cette intention, ainsi que la présence du garde-fou du package derrière.
    $route = Route::getRoutes()->getByName('truss.index');

    expect($route)->not->toBeNull();

    $stack = app('router')->gatherRouteMiddleware($route);

    expect($stack)->toContain(Authenticate::class)
        ->and($stack)->toContain(Authorize::class);
});

it('redirige un invité vers la page de connexion', function (): void {
    // Sans « axn-auth » le package renverrait 200 en local : c'est bien la pile
    // de l'application qui protège ici, pas la gate « viewTruss ».
    $this->get(route('truss.index'))->assertRedirect(route('auth.login'));
});

it('refuse le schéma de la base à un utilisateur non super-administrateur', function (): void {
    // Le refus est un 404, jamais un 403 : Truss ne confirme pas son existence
    // à qui n'a pas le droit de le voir.
    actingAsUserWith(['access admin']);

    $this->get(route('truss.index'))->assertNotFound();
});

it('refuse le schéma de la base hors local, même à un super-administrateur', function (): void {
    // Les tests tournent en « testing » : la gate du package est consultée et
    // refuse tout le monde, faute d'adresse autorisée. C'est le comportement
    // voulu — Truss est un outil de développement, il ne sort pas du local.
    actingAsSuperAdmin();

    $this->get(route('truss.index'))->assertNotFound();
});

it('n’affiche pas le lien du menu « Outils » à un utilisateur non super-administrateur', function (): void {
    // « view logs » est indispensable ici : sans elle le bloc « Outils » entier
    // reste masqué et l'assertion passerait pour la mauvaise raison, sans rien
    // prouver sur la garde du lien lui-même.
    actingAsUserWith(['access admin', 'view logs']);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('collapse-tools')
        ->assertDontSee(route('truss.index'));
});

it('affiche le lien du menu « Outils » à un super-administrateur', function (): void {
    // « is_super_admin » ne confère pas « access admin » : la permission reste
    // nécessaire pour atteindre le tableau de bord où le menu est rendu.
    actingAsSuperAdmin();
    auth()->user()->givePermissionTo(Permission::findOrCreate('access admin', 'web'));

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee(route('truss.index'));
});
