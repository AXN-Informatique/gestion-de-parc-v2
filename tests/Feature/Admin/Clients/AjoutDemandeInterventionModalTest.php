<?php

declare(strict_types=1);

use App\Livewire\AjoutDemandeInterventionModal;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Poste;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Modale « Nouvelle demande d'intervention »
|--------------------------------------------------------------------------
|
| Remplace l'écran d'ajout d'une demande : ouverte depuis la fiche client, la
| liste des demandes et la fiche d'une demande, mêmes règles que la
| modification (DemandeInterventionRequest::regles()).
|
*/

beforeEach(function (): void {
    actingAsUserWith(['access admin', 'manage clients']);
    $this->client = Client::factory()->create();
});

it('s’ouvre depuis la liste et la fiche d’une demande, sans écran dédié', function (): void {
    $demande = DemandeIntervention::factory()->for($this->client)->create();

    foreach ([
        route('admin.clients.demandes-interventions.list', $this->client),
        route('admin.clients.demandes-interventions.edit', [$this->client, $demande]),
    ] as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSeeLivewire(AjoutDemandeInterventionModal::class)
            ->assertSee("\$dispatch('ouvrir-ajout-demande')", false);
    }

    expect(Route::has('admin.clients.demandes-interventions.create'))->toBeFalse()
        ->and(Route::has('admin.clients.demandes-interventions.store'))->toBeFalse();
});

it('crée la demande, numérotée à la suite, et ouvre sa fiche', function (): void {
    DemandeIntervention::factory()->for($this->client)->create(['numero_ticket_client' => 41]);
    $poste = Poste::factory()->for($this->client)->create();

    $composant = Livewire::test(AjoutDemandeInterventionModal::class, ['client' => $this->client])
        ->set('champs.titre', 'Écran noir au démarrage')
        ->set('champs.elementable_type', Poste::class)
        ->set('champs.elementable_id', (string) $poste->id)
        ->call('enregistrer')
        ->assertHasNoErrors();

    $demande = $this->client->demandesInterventions()->where('titre', 'Écran noir au démarrage')->sole();

    $composant->assertRedirect(route('admin.clients.demandes-interventions.edit', [$this->client, $demande]));

    expect($demande->numero_ticket_client)->toBe(42)
        ->and($demande->objet)->toBe('Mineur')
        ->and($demande->elementable_id)->toBe($poste->id)
        ->and($demande->service_id)->toBeNull();
});

it('exige l’élément dès qu’un type de matériel est choisi', function (): void {
    Livewire::test(AjoutDemandeInterventionModal::class, ['client' => $this->client])
        ->set('champs.elementable_type', Poste::class)
        ->call('enregistrer')
        ->assertHasErrors(['elementable_id' => 'required_with']);
});

it('refuse un poste d’un autre client', function (): void {
    $etranger = Poste::factory()->create();

    Livewire::test(AjoutDemandeInterventionModal::class, ['client' => $this->client])
        ->set('champs.elementable_type', Poste::class)
        ->set('champs.elementable_id', (string) $etranger->id)
        ->call('enregistrer')
        ->assertHasErrors(['elementable_id']);

    expect($this->client->demandesInterventions()->count())->toBe(0);
});

it('exige la date de demande', function (): void {
    Livewire::test(AjoutDemandeInterventionModal::class, ['client' => $this->client])
        ->set('champs.date_demande', '')
        ->call('enregistrer')
        ->assertHasErrors(['date_demande']);
});

it('est réservée aux gestionnaires de clients', function (): void {
    actingAsUserWith(['access admin']);

    Livewire::test(AjoutDemandeInterventionModal::class, ['client' => $this->client])->assertForbidden();
});
