<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Services\Interventions\DonneesFicheIntervention;
use App\Services\Interventions\PdfFicheIntervention;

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

it('rend la fiche aux couleurs AXN sans changer son contenu', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => 'Client témoin']);
    $demande = DemandeIntervention::factory()->for($client)->create(['titre' => 'Titre témoin']);
    Intervention::factory()->for($demande)->create(['compte_rendu' => 'Compte-rendu témoin']);

    $this->get(route('admin.clients.demandes-interventions.fiche', [$client, $demande]))
        ->assertSuccessful()
        // Identité : logo AXN en blanc dans le bandeau, police Figtree auto-hébergée.
        ->assertSee('src="data:image/svg+xml;base64,', false)
        ->assertSee('assets/fonts/figtree/Figtree-400.ttf', false)
        // Contenu de la fiche legacy, libellés inchangés.
        ->assertSeeInOrder([
            'Extranet de gestion de parc',
            'Demande d’intervention',
            'N° '.$demande->numero_ticket_client,
            'Client témoin',
            'Date de demande',
            'État',
            'Titre', 'Titre témoin',
            'Matériel concerné',
            'Site géographique', 'Service',
            'Demandeur', 'Demandeur AXN',
            'Lieu d’intervention', 'Problème',
            'Envoi au client',
            'Compte-rendu d’intervention n° '.$demande->numero_ticket_client,
            'Temps passé',
            'Date d’intervention', 'N° d’affaire',
            'Intervenant(s)',
            'Compte-rendu témoin',
            'Sujet de l’intervention',
            'Pièce(s) de vente',
        ], false);
});

it('génère le PDF de la fiche par le service commun aux trois sorties', function (): void {
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $donnees = app(DonneesFicheIntervention::class)->pour($client, $demande, null, pourPdf: true);
    $pdf = app(PdfFicheIntervention::class)->generer($donnees);

    expect($pdf->output())->toStartWith('%PDF')
        ->and($pdf->getDomPDF()->getCanvas()->get_page_count())->toBeGreaterThanOrEqual(1);
});
