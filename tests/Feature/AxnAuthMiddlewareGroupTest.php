<?php

declare(strict_types=1);

use Axn\UsersAccess\Http\Middleware\CheckUserMustChangePassword;
use Axn\UsersAccess\Http\Middleware\TwoFactorMail;
use Axn\UsersAccess\Http\Middleware\TwoFactorTotp;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Groupe de middlewares « axn-auth »
|--------------------------------------------------------------------------
|
| Convention bloquante (CLAUDE.md) : toute route authentifiée utilise le
| groupe « axn-auth » (auth + 2FA TOTP/mail + changement de mot de passe
| obligatoire), jamais « auth » seul.
|
*/

it('définit le groupe axn-auth avec le contenu attendu', function (): void {
    $groups = app('router')->getMiddlewareGroups();

    expect($groups['axn-auth'] ?? null)->toBe([
        'auth',
        'two-factor-totp',
        'two-factor-mail',
        'check-user-must-change-password',
    ]);
});

it('couvre les routes admin par la 2FA', function (): void {
    $route = Route::getRoutes()->getByName('admin.dashboard');

    $stack = app('router')->gatherRouteMiddleware($route);

    expect($stack)
        ->toContain(TwoFactorTotp::class)
        ->toContain(TwoFactorMail::class)
        ->toContain(CheckUserMustChangePassword::class);
});

it('couvre le groupe static-auth par la 2FA', function (): void {
    $resolved = app('router')->resolveMiddleware(['static-auth']);

    expect($resolved)
        ->toContain(Authenticate::class)
        ->toContain(TwoFactorTotp::class)
        ->toContain(TwoFactorMail::class)
        ->toContain(CheckUserMustChangePassword::class);
});
