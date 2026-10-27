<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// DOMAINE PRINCIPAL
// -----------------------------------------------------------------------------

// Route::domain(config('app.url'))
//     ->group(function (): void {

// Public part
// ------------------------------------------------------------------------------

// Pas de site public : la racine renvoie vers l'administration. Le nom `home`
// est conservé car utilisé par axn/laravel-users-access et axn/laravel-sb-admin.
Route::get('/', fn () => redirect()->route('admin.dashboard'))
    ->name('home');

// Admin part
// ------------------------------------------------------------------------------

Route::prefix('admin')
    ->name('admin.')
    ->middleware('axn-auth')
    ->can('access admin')
    ->group(__DIR__.'/web/admin.php');

// Espace client (extranet) — guard `client`, 2 comptes partagés par entreprise
// cliente (cf. App\Models\Client et config/auth.php). Pas de permission Spatie
// ici : ce guard ne porte pas de rôles, seulement la distinction utilisateur
// / administrateur déjà portée par la session (voir LoginController).
// ------------------------------------------------------------------------------

Route::prefix('espace-client')
    ->name('espace-client.')
    ->group(__DIR__.'/web/espace-client.php');

// });

// SOUS DOMAINE
// -----------------------------------------------------------------------------

// @todo mettre un exemple
