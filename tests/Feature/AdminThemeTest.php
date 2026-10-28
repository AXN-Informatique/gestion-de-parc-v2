<?php

declare(strict_types=1);

use App\Enums\AdminTheme;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Thème d'interface du back-office
|--------------------------------------------------------------------------
|
| Le thème de l'utilisateur est posé côté serveur sur <html>
| (resources/views/vendor/sb-admin/layout.blade.php, variable fournie par
| ViewServiceProvider). Invité, pages de connexion, pages d'erreur et espace
| client gardent le thème par défaut, sans attribut.
|
*/

it('pose le thème sombre de l’utilisateur sur <html>', function (): void {
    actingAsUserWith(['access admin'], ['admin_theme' => 'nuit']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-theme="nuit" data-bs-theme="dark"', false);
});

it('pose un thème clair avec data-bs-theme="light"', function (): void {
    actingAsUserWith(['access admin'], ['admin_theme' => 'papier']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-theme="papier" data-bs-theme="light"', false);
});

it('applique Horizon sans choix enregistré', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-theme="horizon" data-bs-theme="light"', false);
});

it('applique Horizon quand la valeur en base est inconnue', function (): void {
    $user = actingAsUserWith(['access admin']);
    DB::table('users')->where('id', $user->id)->update(['admin_theme' => 'theme-retire']);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-theme="horizon" data-bs-theme="light"', false)
        ->assertDontSee('theme-retire', false);
});

it('ne mélange pas les thèmes de deux utilisateurs', function (): void {
    User::factory()->create(['admin_theme' => 'nuit']);
    actingAsUserWith(['access admin'], ['admin_theme' => 'prune']);

    $this->get(route('admin.dashboard'))
        ->assertSee('data-theme="prune"', false)
        ->assertDontSee('data-theme="nuit"', false);
});

it('expose le thème du modèle User', function (): void {
    expect(User::factory()->make(['admin_theme' => 'contraste'])->adminThemeEnum())->toBe(AdminTheme::Contraste)
        ->and(User::factory()->make()->adminThemeEnum())->toBe(AdminTheme::Horizon)
        ->and(User::factory()->make(['admin_theme' => 'x'])->adminThemeEnum())->toBe(AdminTheme::Horizon);
});

it('ne pose aucun thème sur les pages de connexion', function (): void {
    $this->get(route('auth.login'))
        ->assertOk()
        ->assertDontSee('data-theme', false)
        ->assertDontSee('data-bs-theme', false);
});

it('ne pose aucun thème sur une page d’erreur, même connecté avec un thème', function (): void {
    actingAsUserWith(['access admin'], ['admin_theme' => 'nuit']);

    $this->get('/admin/page-inexistante')
        ->assertNotFound()
        ->assertDontSee('data-theme="nuit"', false);
});

it('laisse l’espace client sans thème', function (): void {
    $this->get(route('espace-client.login'))
        ->assertOk()
        ->assertDontSee('data-theme', false);
});

it('ne lance aucune requête supplémentaire pour lire le thème', function (): void {
    actingAsUserWith(['access admin'], ['admin_theme' => 'nuit']);

    DB::enableQueryLog();
    $this->get(route('admin.dashboard'))->assertOk();

    $themeQueries = array_filter(
        DB::getQueryLog(),
        fn (array $query): bool => str_contains((string) $query['query'], 'admin_theme')
    );

    expect($themeQueries)->toBeEmpty();
});
