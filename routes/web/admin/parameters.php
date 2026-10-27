<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Réglages application
Route::prefix('reglages')
    ->name('app-settings.')
    ->group(__DIR__.'/parameters/app-settings.php');

// Référentiel « gestion de parc »
Route::prefix('referentiel-parc')
    ->name('referentiel.')
    ->group(__DIR__.'/parameters/referentiel.php');
