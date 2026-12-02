<?php

declare(strict_types=1);

use App\Livewire\AjoutCompteRenduModal;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\Site;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Ajout d'un compte-rendu d'intervention — modale Livewire
|--------------------------------------------------------------------------
|
| L'ancien écran d'ajout (routes `interventions.create` / `.store`) est
| remplacé par une modale ouverte depuis la fiche de la demande, la liste de
| ses comptes-rendus ou la fiche d'un compte-rendu.
|
*/

beforeEach(function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $this->client = Client::factory()->create();
    $this->demande = DemandeIntervention::factory()->for($this->client)->create();
});

it('ouvre la modale depuis la liste et la fiche d’un compte-rendu, sans écran d’ajout dédié', function (): void {
    $intervention = Intervention::factory()->for($this->demande)->create();

    // Sur la fiche de la demande, l'ajout passe par l'espace « Suivi »
    // (SuiviDemandeModalTest).
    foreach ([
        route('admin.clients.demandes-interventions.interventions.list', [$this->client, $this->demande]),
        route('admin.clients.demandes-interventions.interventions.edit', [$this->client, $this->demande, $intervention]),
    ] as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSeeLivewire(AjoutCompteRenduModal::class)
            ->assertSee("\$dispatch('ouvrir-ajout-compte-rendu')", false);
    }

    expect(Route::has('admin.clients.demandes-interventions.interventions.create'))->toBeFalse()
        ->and(Route::has('admin.clients.demandes-interventions.interventions.store'))->toBeFalse()
        // Les routes d'ajout d'une demande, elles, restent en place.
        ->and(Route::has('admin.clients.demandes-interventions.create'))->toBeTrue();
});

it('crée le compte-rendu, numéroté à la suite, et ouvre sa fiche', function (): void {
    Intervention::factory()->for($this->demande)->create(['numero_sequence' => 3]);
    $site = Site::factory()->for($this->client)->create();

    Livewire::test(AjoutCompteRenduModal::class, ['client' => $this->client, 'demande' => $this->demande])
        ->set('champs.date_realisation', '2026-11-30')
        ->set('champs.sujet', 'Réseau')
        ->set('champs.est_maintenance', true)
        ->set('champs.site_id', (string) $site->id)
        ->set('champs.compte_rendu', 'Remplacement du switch')
        ->set('champs.duree_trajet_minutes', 20)
        ->call('enregistrer')
        ->assertHasNoErrors();

    $intervention = $this->demande->interventions()->where('numero_sequence', 4)->firstOrFail();

    expect($intervention->date_realisation->format('Y-m-d'))->toBe('2026-11-30')
        ->and($intervention->sujet)->toBe('Réseau')
        ->and($intervention->est_maintenance)->toBeTrue()
        ->and($intervention->est_installation)->toBeFalse()
        ->and($intervention->site_id)->toBe($site->id)
        ->and($intervention->duree_trajet_minutes)->toBe(20)
        ->and($intervention->client_logiciel_id)->toBeNull();
});

it('redirige vers la fiche du nouveau compte-rendu', function (): void {
    $composant = Livewire::test(AjoutCompteRenduModal::class, ['client' => $this->client, 'demande' => $this->demande])
        ->set('champs.date_realisation', '2026-11-30')
        ->call('enregistrer');

    $intervention = $this->demande->interventions()->firstOrFail();

    $composant->assertRedirect(route('admin.clients.demandes-interventions.interventions.edit', [$this->client, $this->demande, $intervention]));
});

it('exige la date de réalisation et refuse un site d’un autre client', function (): void {
    $siteEtranger = Site::factory()->create();

    Livewire::test(AjoutCompteRenduModal::class, ['client' => $this->client, 'demande' => $this->demande])
        ->set('champs.site_id', (string) $siteEtranger->id)
        ->call('enregistrer')
        ->assertHasErrors(['date_realisation', 'site_id'])
        ->assertNoRedirect();

    expect($this->demande->interventions()->count())->toBe(0);
});

it('n’est accessible qu’avec le droit de gérer les clients', function (): void {
    actingAsUserWith(['access admin']);

    Livewire::test(AjoutCompteRenduModal::class, ['client' => $this->client, 'demande' => $this->demande])
        ->assertForbidden();
});
