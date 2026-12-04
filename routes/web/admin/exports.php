<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ExportsController;
use Illuminate\Support\Facades\Route;

// Écran unique des exports Excel (remplace les cinq liens du menu « Gestion » de la v1). Les téléchargements restent portés
// par les routes `admin.clients.export-*` : cet écran ne fait que les regrouper et recueillir leurs critères.
Route::get('/', [ExportsController::class, 'index'])->name('index');

// Contrats d'un client, pour le choix du contrat dans le panneau « Heures d'un client » (JSON).
Route::get('/clients/{client}/contrats', [ExportsController::class, 'contratsClient'])->name('contrats-client');
