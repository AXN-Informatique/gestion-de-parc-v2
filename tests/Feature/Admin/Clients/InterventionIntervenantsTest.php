<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\IntervenantIntervention;
use App\Models\Intervention;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Temps par intervenant (admin) — écran rouvert le 2026-09-23
|--------------------------------------------------------------------------
|
| Le legacy (`clt_tache.php`, bloc « intervenants ») permet d'ajouter/retirer
| un intervenant et de saisir ses heures bureau/site, y compris négatives pour
| une régularisation. La saisie avait été fermée en Phase 7 faute de personnel
| AXN importé dans `users` ; elle est rouverte maintenant que
| `intervenants:import` l'a fait.
|
*/

it('ajoute un temps d’intervenant sur une intervention', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    $technicien = User::factory()->create();

    $this->post(
        route('admin.clients.demandes-interventions.interventions.intervenants.store', [$client, $demande, $intervention]),
        ['intervenant_id' => $technicien->id, 'duree_bureau_minutes' => 60, 'duree_site_minutes' => 30],
    )->assertRedirect();

    expect(IntervenantIntervention::query()
        ->where('intervention_id', $intervention->id)
        ->where('intervenant_id', $technicien->id)
        ->where('duree_bureau_minutes', 60)
        ->where('duree_site_minutes', 30)
        ->exists())->toBeTrue();
});

it('accepte une durée négative pour une régularisation, comme le legacy', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    $technicien = User::factory()->create();

    $this->post(
        route('admin.clients.demandes-interventions.interventions.intervenants.store', [$client, $demande, $intervention]),
        ['intervenant_id' => $technicien->id, 'duree_bureau_minutes' => -120, 'duree_site_minutes' => 0],
    )->assertRedirect()->assertSessionDoesntHaveErrors();

    expect(IntervenantIntervention::where('intervention_id', $intervention->id)->first()->duree_bureau_minutes)
        ->toBe(-120);
});

it('modifie le temps d’un intervenant déjà saisi', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    $technicien = User::factory()->create();
    $ligne = IntervenantIntervention::factory()->for($intervention)->create([
        'intervenant_id' => $technicien->id,
        'duree_bureau_minutes' => 30,
    ]);

    $this->put(
        route('admin.clients.demandes-interventions.interventions.intervenants.update', [$client, $demande, $intervention, $ligne]),
        ['intervenant_id' => $technicien->id, 'duree_bureau_minutes' => 90, 'duree_site_minutes' => 0],
    )->assertRedirect();

    expect($ligne->refresh()->duree_bureau_minutes)->toBe(90);
});

it('modifie le temps d’un intervenant sans reposter « intervenant_id », régression du 2026-09-23', function (): void {
    // Le formulaire réel de mise à jour d'une ligne (partials/intervenants.blade.php)
    // ne poste jamais `intervenant_id` : il est déjà fixé par la ligne visée
    // (paramètre de route). La requête partagée avec `store()` l'exigeait pourtant
    // toujours, faisant échouer silencieusement toute modification en conditions
    // réelles (validation 422, jamais affichée sur cet écran).
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    $ligne = IntervenantIntervention::factory()->for($intervention)->create([
        'duree_bureau_minutes' => 30,
        'duree_site_minutes' => 0,
    ]);

    $this->put(
        route('admin.clients.demandes-interventions.interventions.intervenants.update', [$client, $demande, $intervention, $ligne]),
        ['duree_bureau_minutes' => 0, 'duree_site_minutes' => 40],
    )->assertRedirect()->assertSessionDoesntHaveErrors();

    expect($ligne->refresh())
        ->duree_bureau_minutes->toBe(0)
        ->duree_site_minutes->toBe(40);
});

it('rattache le formulaire de mise à jour d’une ligne hors du tableau, régression du 2026-09-23', function (): void {
    // `<form>` n'est pas un contenu de table valide entre <tr> et <td> : un
    // navigateur en sort le tag (foster parenting), détachant silencieusement
    // ses champs. Le bouton « Enregistrer » de chaque ligne ne soumettait donc
    // plus rien en conditions réelles, alors que les tests HTTP directs sur le
    // contrôleur (ci-dessus) passaient — ils ne rendent jamais le HTML dans un
    // navigateur. Verrouille la structure : chaque champ de saisie référence,
    // par l'attribut `form`, un <form> déclaré en dehors du tableau.
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    $ligne = IntervenantIntervention::factory()->for($intervention)->create();

    $content = $this->get(route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]))
        ->assertSuccessful()
        ->getContent();

    $idFormulaire = 'form-maj-intervenant-'.$ligne->id;

    expect($content)
        ->toContain('form="'.$idFormulaire.'"')
        ->toContain('<form id="'.$idFormulaire.'"');

    // Le <form> référencé ne doit pas être imbriqué dans le tableau : c'est
    // justement ce qui causait le détachement des champs.
    $positionTableau = mb_strpos($content, '<table');
    $finTableau = mb_strpos($content, '</table>', $positionTableau);
    $positionFormulaire = mb_strpos($content, '<form id="'.$idFormulaire.'"');

    expect($positionFormulaire)->toBeGreaterThan($finTableau);
});

it('retire un temps d’intervenant', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    $ligne = IntervenantIntervention::factory()->for($intervention)->create();

    $this->delete(
        route('admin.clients.demandes-interventions.interventions.intervenants.destroy', [$client, $demande, $intervention, $ligne]),
    )->assertRedirect();

    expect(IntervenantIntervention::find($ligne->id))->toBeNull();
});

it('affiche la saisie des durées dans la classe de largeur du thème, sans style inline', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create();
    IntervenantIntervention::factory()->for($intervention)->create();

    $this->get(route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]))
        ->assertSuccessful()
        ->assertSee('class="form-control form-control-sm input-duree"', false)
        ->assertDontSee('style="width: 6rem;"', false);
});
