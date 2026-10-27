<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MaquettesFicheClientController;
use App\Http\Controllers\Admin\Profile\NotificationsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

// maquettes de la fiche client (local uniquement)
if (app()->environment('local')) {
    Route::get('maquettes/fiche-client', [MaquettesFicheClientController::class, 'index'])->name('maquettes.fiche-client.index');
    Route::get('maquettes/fiche-client/{variante}/{client}', [MaquettesFicheClientController::class, 'show'])->name('maquettes.fiche-client.show');
}

// onglet « Notifications » du profil utilisateur
Route::get('profil/notifications', NotificationsController::class)
    ->name('profile.notifications.edit');

// clients & annuaire
Route::prefix('clients')
    ->name('clients.')
    ->middleware('can:manage clients')
    ->group(__DIR__.'/admin/clients.php');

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
