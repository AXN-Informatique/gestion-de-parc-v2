<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Parameters\AppSettings\AdministrationInterfaceController;
use App\Http\Controllers\Admin\Parameters\AppSettings\ContactsController;
use App\Http\Controllers\Admin\Parameters\AppSettings\CoordonneesController;
use App\Http\Controllers\Admin\Parameters\AppSettings\GestionParcController;
use App\Http\Controllers\Admin\Parameters\AppSettings\InformationsSocieteController;
use Illuminate\Support\Facades\Route;

// Redirection vers l'onglet par défaut (coordonnées)
Route::redirect('/', '/admin/parametres/reglages/coordonnees')->name('index');

// Coordonnées
Route::get('/coordonnees', [CoordonneesController::class, 'edit'])
    ->name('coordonnees.edit')
    ->can('manage app-settings coordonnees');

Route::post('/coordonnees', [CoordonneesController::class, 'update'])
    ->name('coordonnees.update')
    ->can('manage app-settings coordonnees');

// Contacts
Route::get('/contacts', [ContactsController::class, 'edit'])
    ->name('contacts.edit')
    ->can('manage app-settings contacts');

Route::post('/contacts', [ContactsController::class, 'update'])
    ->name('contacts.update')
    ->can('manage app-settings contacts');

// Informations société
Route::get('/informations-societe', [InformationsSocieteController::class, 'edit'])
    ->name('informations-societe.edit')
    ->can('manage app-settings informations-societe');

Route::post('/informations-societe', [InformationsSocieteController::class, 'update'])
    ->name('informations-societe.update')
    ->can('manage app-settings informations-societe');

// Interface d'administration
Route::get('/administration-interface', [AdministrationInterfaceController::class, 'edit'])
    ->name('administration-interface.edit')
    ->can('manage app-settings administration-interface');

Route::post('/administration-interface', [AdministrationInterfaceController::class, 'update'])
    ->name('administration-interface.update')
    ->can('manage app-settings administration-interface');

// Gestion de parc (ex-table `parametres` du legacy gestion-de-parc, décision D3)
Route::get('/gestion-parc', [GestionParcController::class, 'edit'])
    ->name('gestion-parc.edit')
    ->can('manage app-settings gestion-parc');

Route::post('/gestion-parc', [GestionParcController::class, 'update'])
    ->name('gestion-parc.update')
    ->can('manage app-settings gestion-parc');
