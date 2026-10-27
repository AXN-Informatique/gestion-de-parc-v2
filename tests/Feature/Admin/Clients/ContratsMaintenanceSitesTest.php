<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Site;

/*
|--------------------------------------------------------------------------
| Rattachements site ↔ contrat de maintenance depuis la fiche contrat
|--------------------------------------------------------------------------
|
| Corrige la régression relevée par l'audit champ par champ (doc/migration-
| laravel/06-verification-champs-validation.md, R17) : le legacy
| (`clt_site_pop.php`) n'a jamais détaché un rattachement depuis cet écran
| (UPDATE si la ligne existe, INSERT sinon, jamais DELETE) — `sync()` le
| faisait à tort, y compris pour des sites d'un AUTRE client (12 cas réels).
|
*/

it('ne détache jamais un site d’un autre client déjà rattaché au contrat', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $autreClient = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();
    $siteAutreClient = Site::factory()->for($autreClient)->create();

    // Rattachement historique inter-clients, tel qu'importé du legacy.
    $contrat->sites()->attach($siteAutreClient->id, ['duree_deplacement_minutes' => 20]);

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), [
        'numero_contrat' => $contrat->numero_contrat,
        'date_debut' => $contrat->date_debut->toDateString(),
        'duree_mois' => $contrat->duree_mois,
        'date_fin' => $contrat->date_fin->toDateString(),
        'type_id' => $contrat->type_id,
        'etat_id' => $contrat->etat_id,
        'duree_forfait_minutes' => $contrat->duree_forfait_minutes,
        'sites_soumis' => '1',
        'sites' => [],
    ])->assertRedirect();

    expect($contrat->sites()->where('sites.id', $siteAutreClient->id)->exists())->toBeTrue();
});

it('n’écrase pas la durée de déplacement d’un site du client resté coché', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();
    $site = Site::factory()->for($client)->create();
    $contrat->sites()->attach($site->id, ['duree_deplacement_minutes' => 45]);

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), [
        'numero_contrat' => $contrat->numero_contrat,
        'date_debut' => $contrat->date_debut->toDateString(),
        'duree_mois' => $contrat->duree_mois,
        'date_fin' => $contrat->date_fin->toDateString(),
        'type_id' => $contrat->type_id,
        'etat_id' => $contrat->etat_id,
        'duree_forfait_minutes' => $contrat->duree_forfait_minutes,
        'sites_soumis' => '1',
        'sites' => [$site->id],
        'durees_deplacement' => [$site->id => 90],
    ])->assertRedirect();

    expect($contrat->sites()->where('sites.id', $site->id)->first()->pivot->duree_deplacement_minutes)
        ->toBe(90);
});

it('accepte plusieurs adresses e-mail séparées par des virgules sur le contrat', function () {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), [
        'numero_contrat' => $contrat->numero_contrat,
        'date_debut' => $contrat->date_debut->toDateString(),
        'duree_mois' => $contrat->duree_mois,
        'date_fin' => $contrat->date_fin->toDateString(),
        'type_id' => $contrat->type_id,
        'etat_id' => $contrat->etat_id,
        'duree_forfait_minutes' => $contrat->duree_forfait_minutes,
        'email_envoi_compte_rendu' => 'compta@client.fr,direction@client.fr',
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    expect($contrat->refresh()->email_envoi_compte_rendu)->toBe('compta@client.fr,direction@client.fr');
});
