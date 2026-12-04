<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Profile\AppearanceController;
use App\Http\Controllers\Admin\Profile\NotificationsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

// onglet « Notifications » du profil utilisateur
Route::get('profil/notifications', NotificationsController::class)
    ->name('profile.notifications.edit');

// onglet « Apparence » du profil utilisateur (thème d'interface)
Route::get('profil/apparence', [AppearanceController::class, 'edit'])
    ->name('profile.appearance.edit');
Route::put('profil/apparence', [AppearanceController::class, 'update'])
    ->name('profile.appearance.update');

// clients & annuaire
Route::prefix('clients')
    ->name('clients.')
    ->middleware('can:manage clients')
    ->group(__DIR__.'/admin/clients.php');

// exports Excel (écran unique)
Route::prefix('exports')
    ->name('exports.')
    ->middleware('can:manage clients')
    ->group(__DIR__.'/admin/exports.php');

// paramètres
Route::prefix('parametres')
    ->name('parameters.')
    ->middleware('can:manage parameters')
    ->group(__DIR__.'/admin/parameters.php');

// outils
Route::prefix('outils')
    ->name('tools.')
    ->middleware('superadmin')
    ->group(__DIR__.'/admin/tools.php');
