<?php

declare(strict_types=1);

use App\Livewire\AjoutContratMaintenanceModal;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\EtatContratMaintenance;
use App\Models\TypeContratMaintenance;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Ajout d'un contrat de maintenance en modale
|--------------------------------------------------------------------------
|
| L'écran « Ajouter un contrat de maintenance » est remplacé par la modale
| Livewire AjoutContratMaintenanceModal (événement `ouvrir-ajout-contrat`),
| montée sur la liste des contrats du client et sur la fiche d'un contrat.
|
*/

it('ouvre l’ajout d’un contrat en modale depuis la liste et la fiche, sans écran dédié', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();

    $urls = [
        route('admin.clients.contrats-maintenance.list', $client),
        route('admin.clients.contrats-maintenance.edit', [$client, $contrat]),
    ];

    foreach ($urls as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSeeLivewire(AjoutContratMaintenanceModal::class)
            ->assertSee("\$dispatch('ouvrir-ajout-contrat')", false);
    }

    expect(Route::has('admin.clients.contrats-maintenance.create'))->toBeFalse()
        ->and(Route::has('admin.clients.contrats-maintenance.store'))->toBeFalse();
});

it('crée un contrat depuis la modale, durées recomposées en minutes, et ouvre sa fiche', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $type = TypeContratMaintenance::factory()->create();
    $etat = EtatContratMaintenance::factory()->create();

    $composant = Livewire::test(AjoutContratMaintenanceModal::class, ['client' => $client])
        ->set('champs.numero_contrat', 'CM-2026-01')
        ->set('champs.type_id', (string) $type->id)
        ->set('champs.etat_id', (string) $etat->id)
        ->set('champs.date_debut', '2026-01-01')
        ->set('champs.date_fin', '2026-12-31')
        ->set('champs.duree_mois', '12')
        ->set('champs.duree_forfait_minutes_h', '10')
        ->set('champs.duree_forfait_minutes_m', '30')
        ->set('champs.solde_initial_minutes_h', '-0')
        ->set('champs.solde_initial_minutes_m', '15')
        ->set('champs.est_plafonne', false)
        ->call('enregistrer')
        ->assertHasNoErrors();

    $contrat = $client->contratsMaintenance()->where('numero_contrat', 'CM-2026-01')->firstOrFail();

    $composant->assertRedirect(route('admin.clients.contrats-maintenance.edit', [$client, $contrat]));

    expect($contrat->duree_forfait_minutes)->toBe(630)
        ->and($contrat->solde_initial_minutes)->toBe(-15)
        ->and($contrat->plafond_minutes)->toBe(0)
        ->and($contrat->est_plafonne)->toBeFalse()
        ->and($contrat->depassement_facturable)->toBeTrue()
        ->and($contrat->periodicite_id)->toBeNull()
        ->and($contrat->mode_envoi)->toBeNull();
});

it('refuse un contrat incomplet ou une durée mal formée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    Livewire::test(AjoutContratMaintenanceModal::class, ['client' => $client])
        ->set('champs.plafond_minutes_m', '75')
        ->call('enregistrer')
        ->assertHasErrors(['numero_contrat', 'type_id', 'etat_id', 'date_debut', 'date_fin', 'duree_mois', 'plafond_minutes_m'])
        ->assertNoRedirect();

    expect($client->contratsMaintenance()->exists())->toBeFalse();
});

it('réserve la modale d’ajout aux gestionnaires de clients', function (): void {
    actingAsUserWith(['access admin']);

    Livewire::test(AjoutContratMaintenanceModal::class, ['client' => Client::factory()->create()])
        ->assertForbidden();
});
