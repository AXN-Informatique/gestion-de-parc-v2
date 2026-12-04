<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Site;

/*
|--------------------------------------------------------------------------
| Durées du contrat de maintenance saisies en heures + minutes
|--------------------------------------------------------------------------
|
| Le formulaire saisit les durées en heures + minutes (<x-duree-input>, champs
| `{champ}_h` / `{champ}_m`) ; ContratMaintenanceRequest les recompose en
| minutes, l'unité de stockage. Un envoi direct en minutes reste accepté.
|
*/

/**
 * Champs obligatoires d'un contrat existant, à compléter par chaque test.
 *
 * @return array<string, mixed>
 */
function donneesContratDurees(ContratMaintenance $contrat): array
{
    return [
        'numero_contrat' => $contrat->numero_contrat,
        'date_debut' => $contrat->date_debut->toDateString(),
        'duree_mois' => $contrat->duree_mois,
        'date_fin' => $contrat->date_fin->toDateString(),
        'type_id' => $contrat->type_id,
        'etat_id' => $contrat->etat_id,
    ];
}

it('enregistre en minutes les durées saisies en heures et minutes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), donneesContratDurees($contrat) + [
        'duree_forfait_minutes_h' => '7',
        'duree_forfait_minutes_m' => '30',
        'depassement_autorise_minutes_h' => '15',
        'depassement_autorise_minutes_m' => '0',
        'plafond_minutes_h' => '',
        'plafond_minutes_m' => '45',
        'solde_initial_minutes_h' => '34',
        'solde_initial_minutes_m' => '',
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $contrat->refresh();

    expect($contrat->duree_forfait_minutes)->toBe(450)
        ->and($contrat->depassement_autorise_minutes)->toBe(900)
        ->and($contrat->plafond_minutes)->toBe(45)
        ->and($contrat->solde_initial_minutes)->toBe(2040);
});

it('accepte un solde initial négatif, le signe porté par les heures', function (string $heures, string $minutes, int $attendu): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), donneesContratDurees($contrat) + [
        'solde_initial_minutes_h' => $heures,
        'solde_initial_minutes_m' => $minutes,
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    expect($contrat->refresh()->solde_initial_minutes)->toBe($attendu);
})->with([
    'dette de 2h30' => ['-2', '30', -150],
    'dette de moins d’une heure' => ['-0', '15', -15],
]);

it('refuse des minutes au-delà de 59 et une durée négative hors solde initial', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create(['duree_forfait_minutes' => 420]);

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), donneesContratDurees($contrat) + [
        'duree_forfait_minutes_h' => '7',
        'duree_forfait_minutes_m' => '75',
        'plafond_minutes_h' => '-1',
        'plafond_minutes_m' => '0',
    ])->assertSessionHasErrors(['duree_forfait_minutes_m', 'plafond_minutes_h']);

    expect($contrat->refresh()->duree_forfait_minutes)->toBe(420);
});

it('enregistre la durée de déplacement d’un site saisie en heures et minutes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();
    $site = Site::factory()->for($client)->create();

    $this->put(route('admin.clients.contrats-maintenance.update', [$client, $contrat]), donneesContratDurees($contrat) + [
        'sites_soumis' => '1',
        'sites' => [$site->id],
        'durees_deplacement_h' => [$site->id => '1'],
        'durees_deplacement_m' => [$site->id => '15'],
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    expect($contrat->sites()->where('sites.id', $site->id)->first()->pivot->duree_deplacement_minutes)
        ->toBe(75);
});

it('affiche les durées en heures et minutes dans le formulaire', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'duree_forfait_minutes' => 450,
        'solde_initial_minutes' => -15,
    ]);

    $this->get(route('admin.clients.contrats-maintenance.edit', [$client, $contrat]))
        ->assertSuccessful()
        ->assertSee('name="duree_forfait_minutes_h" id="duree_forfait_minutes-h"', false)
        ->assertSee('value="7"', false)
        ->assertSee('value="30"', false)
        ->assertSee('name="solde_initial_minutes_h"', false)
        ->assertSee('value="-0"', false);
});
