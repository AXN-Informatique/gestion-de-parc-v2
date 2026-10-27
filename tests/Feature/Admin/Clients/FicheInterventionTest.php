<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;

/*
|--------------------------------------------------------------------------
| Fiche d'intervention (admin) — régression du 2026-09-23
|--------------------------------------------------------------------------
|
| FicheInterventionController référençait App\Services\Interventions\
| DonneesFicheIntervention sans l'importer : PHP résolvait le type-hint du
| constructeur dans le namespace du contrôleur (App\Http\Controllers\Admin\
| Clients\DonneesFicheIntervention), classe inexistante — 500 sur la fiche,
| le PDF et l'envoi par e-mail dès qu'une demande d'intervention en avait
| besoin. Le pendant EspaceClient avait le bon `use` ; seul celui-ci en était
| privé.
|
*/

it('affiche la fiche HTML d’une demande d’intervention sans erreur', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->get(route('admin.clients.demandes-interventions.fiche', [$client, $demande]))
        ->assertSuccessful();
});

it('génère le PDF d’une demande d’intervention sans erreur', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->get(route('admin.clients.demandes-interventions.fiche.pdf', [$client, $demande]))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
});
