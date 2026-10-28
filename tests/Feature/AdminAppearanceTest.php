<?php

declare(strict_types=1);

use App\Enums\AdminTheme;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Onglet « Apparence » du profil
|--------------------------------------------------------------------------
|
| Chaque utilisateur choisit son thème d'interface ; la requête ne désigne
| jamais un autre utilisateur. Horizon (défaut) est stocké comme NULL.
|
*/

it('redirige un invité vers la connexion', function (): void {
    $this->get(route('admin.profile.appearance.edit'))->assertRedirect(route('auth.login'));
    $this->put(route('admin.profile.appearance.update'), ['admin_theme' => 'nuit'])
        ->assertRedirect(route('auth.login'));
});

it('liste l’onglet « Apparence » dans le profil et répond 200', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.profile.appearance.edit'))
        ->assertOk()
        ->assertSee(trans('appearance.tab_label'))
        ->assertSee(route('admin.profile.appearance.edit'), false);
});

it('affiche les six cartes et coche Horizon sans choix enregistré', function (): void {
    actingAsUserWith(['access admin']);

    $response = $this->get(route('admin.profile.appearance.edit'))->assertOk();

    foreach (AdminTheme::cases() as $theme) {
        $response->assertSee('id="theme-'.$theme->value.'"', false)
            ->assertSee($theme->libelle());
    }

    expect(substr_count($response->getContent(), 'name="admin_theme"'))->toBe(6)
        ->and(preg_match('/id="theme-horizon" value="horizon"[^>]*checked/s', $response->getContent()))->toBe(1)
        ->and(substr_count($response->getContent(), ' checked'))->toBe(1);
});

it('coche le thème enregistré de l’utilisateur', function (): void {
    actingAsUserWith(['access admin'], ['admin_theme' => 'prune']);

    $content = $this->get(route('admin.profile.appearance.edit'))->assertOk()->getContent();

    expect(preg_match('/id="theme-prune" value="prune"[^>]*checked/s', $content))->toBe(1)
        ->and(preg_match('/id="theme-horizon" value="horizon"[^>]*checked/s', $content))->toBe(0);
});

it('enregistre le thème choisi, avec message de confirmation et redirection', function (): void {
    $user = actingAsUserWith(['access admin']);

    $this->put(route('admin.profile.appearance.update'), ['admin_theme' => 'nuit'])
        ->assertRedirect(route('admin.profile.appearance.edit'));

    expect($user->fresh()->admin_theme)->toBe('nuit');

    $this->get(route('admin.profile.appearance.edit'))
        ->assertSee(trans('appearance.saved'), false);
});

it('applique le thème dès la page suivante', function (): void {
    actingAsUserWith(['access admin']);

    $this->put(route('admin.profile.appearance.update'), ['admin_theme' => 'nuit']);

    $this->get(route('admin.dashboard'))
        ->assertSee('data-theme="nuit" data-bs-theme="dark"', false);
});

it('stocke Horizon comme « aucun choix »', function (): void {
    $user = actingAsUserWith(['access admin'], ['admin_theme' => 'nuit']);

    $this->put(route('admin.profile.appearance.update'), ['admin_theme' => 'horizon'])
        ->assertRedirect(route('admin.profile.appearance.edit'));

    expect($user->fresh()->admin_theme)->toBeNull();
});

it('refuse une valeur inconnue ou absente sans modifier la base', function (array $payload): void {
    $user = actingAsUserWith(['access admin'], ['admin_theme' => 'papier']);

    $this->from(route('admin.profile.appearance.edit'))
        ->put(route('admin.profile.appearance.update'), $payload)
        ->assertRedirect(route('admin.profile.appearance.edit'))
        ->assertSessionHasErrors('admin_theme');

    expect($user->fresh()->admin_theme)->toBe('papier');
})->with([
    'valeur inconnue' => [['admin_theme' => 'neon']],
    'absente' => [[]],
    'tableau' => [['admin_theme' => ['nuit']]],
]);

it('refuse la valeur invalide en JSON avec une erreur 422', function (): void {
    actingAsUserWith(['access admin']);

    $this->putJson(route('admin.profile.appearance.update'), ['admin_theme' => 'neon'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('admin_theme');
});

it('ne modifie jamais le thème d’un autre utilisateur', function (): void {
    $autre = User::factory()->create(['admin_theme' => 'prune']);
    $moi = actingAsUserWith(['access admin']);

    $this->put(route('admin.profile.appearance.update'), [
        'admin_theme' => 'nuit',
        'id' => $autre->id,
        'user_id' => $autre->id,
    ])->assertRedirect(route('admin.profile.appearance.edit'));

    expect($moi->fresh()->admin_theme)->toBe('nuit')
        ->and(DB::table('users')->where('id', $autre->id)->value('admin_theme'))->toBe('prune');
});

it('refuse l’onglet à un utilisateur sans accès à l’administration', function (): void {
    actingAsUserWith();

    $this->get(route('admin.profile.appearance.edit'))->assertForbidden();
    $this->put(route('admin.profile.appearance.update'), ['admin_theme' => 'nuit'])->assertForbidden();
});
