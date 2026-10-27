<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pages de connexion
|--------------------------------------------------------------------------
|
| Vérifie que les deux écrans d'identification répondent et affichent leur
| formulaire, et que la carte d'authentification (markup surchargé dans
| resources/views/vendor/sb-admin/layout-auth.blade.php) est bien rendue.
|
*/

it('affiche le formulaire d’identification administrateur', function (): void {
    $this->get(route('auth.login'))
        ->assertOk()
        ->assertSee('class="card auth-card"', false)
        ->assertSee('name="login"', false)
        ->assertSee('name="password"', false)
        ->assertSee(__('users-access::login.submit'), false)
        ->assertSee(route('auth.password.email'), false)
        ->assertSee(__('users-access::login.forgot_password'), false);
});

it('affiche le formulaire de connexion à l’espace client', function (): void {
    $this->get(route('espace-client.login'))
        ->assertOk()
        ->assertSee('class="card auth-card"', false)
        ->assertSee('name="login"', false)
        ->assertSee('name="password"', false)
        ->assertSee('Connexion')
        ->assertDontSee(route('auth.password.email'), false);
});
