<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\EtatTache;
use App\Models\Intervention;
use App\Services\DemandesInterventions\PresentationDemande;

/*
|--------------------------------------------------------------------------
| Module « Demandes d'intervention » tous clients, avec soft delete
|--------------------------------------------------------------------------
*/

it('liste les demandes de tous les clients avec filtre client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $a = Client::factory()->create(['raison_sociale' => 'Alpha Industrie']);
    $b = Client::factory()->create(['raison_sociale' => 'Bravo Services']);
    DemandeIntervention::factory()->for($a)->create(['titre' => 'Panne alpha']);
    DemandeIntervention::factory()->for($b)->create(['titre' => 'Panne bravo']);

    $this->get(route('admin.clients.toutes-demandes-interventions.list'))
        ->assertSuccessful()
        ->assertSee('Panne alpha')
        ->assertSee('Panne bravo');

    $this->get(route('admin.clients.toutes-demandes-interventions.list', ['s' => ['client' => 'Alpha'], 'as' => 1]))
        ->assertSuccessful()
        ->assertSee('Panne alpha')
        ->assertDontSee('Panne bravo');

    $this->get(route('admin.clients.toutes-demandes-interventions.list', ['o' => ['client_raison_sociale' => -1]]))
        ->assertSuccessful();
});

it('archive puis restaure une demande sans la supprimer', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create(['titre' => 'À archiver']);

    $this->patch(route('admin.clients.demandes-interventions.archive', [$client, $demande]))
        ->assertRedirect();

    expect(DemandeIntervention::find($demande->id))->toBeNull()
        ->and(DemandeIntervention::withTrashed()->find($demande->id)?->trashed())->toBeTrue();

    $this->get(route('admin.clients.toutes-demandes-interventions.list'))->assertDontSee('À archiver');
    $this->get(route('admin.clients.toutes-demandes-interventions.archives'))
        ->assertSuccessful()
        ->assertSee('À archiver');
    $this->get(route('admin.clients.demandes-interventions.archives', $client))
        ->assertSuccessful()
        ->assertSee('À archiver');

    $this->patch(route('admin.clients.demandes-interventions.restore', [$client, $demande->id]))
        ->assertRedirect();

    expect(DemandeIntervention::find($demande->id))->not->toBeNull();
});

it('réserve le numéro de ticket d’une demande archivée', function (): void {
    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create(['numero_ticket_client' => 7]);
    $demande->delete();

    expect(DemandeIntervention::prochainNumeroPour($client))->toBe(8);
});

it('filtre la liste globale sur un client et affiche l’aperçu sur sa fiche', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $a = Client::factory()->create(['raison_sociale' => 'Alpha Industrie']);
    $b = Client::factory()->create(['raison_sociale' => 'Bravo Services']);
    DemandeIntervention::factory()->for($a)->create(['titre' => 'Panne alpha']);
    DemandeIntervention::factory()->for($b)->create(['titre' => 'Panne bravo']);

    $this->get(route('admin.clients.toutes-demandes-interventions.list', ['s' => ['client_id' => $a->id]]))
        ->assertSuccessful()
        ->assertSee('Panne alpha')
        ->assertDontSee('Panne bravo')
        ->assertSee('Client : Alpha Industrie');

    $this->get(route('admin.clients.edit', $a))
        ->assertSuccessful()
        ->assertSee('apercu-demandes-interventions')
        ->assertSee('Panne alpha')
        ->assertSee('Voir la liste complète');
});

it('présente l’état, les comptes-rendus et l’urgence dans l’aperçu de la fiche client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $etat = EtatTache::query()->firstOrCreate(['libelle' => 'En cours de réalisation']);
    $demande = DemandeIntervention::factory()->for($client)->create([
        'titre' => 'Poste qui ne démarre plus',
        'etat_id' => $etat->id,
        'date_demande' => now()->subDays(12),
    ]);

    foreach (range(1, 4) as $numero) {
        Intervention::factory()->for($demande, 'demandeIntervention')->create(['numero_sequence' => $numero]);
    }
    DemandeIntervention::factory()->for($client)->create(['titre' => 'Sans état ici', 'etat_id' => null]);

    $this->get(route('admin.clients.edit', $client))
        ->assertSuccessful()
        ->assertSee('data-accordeon-demandes', false)
        ->assertSee('etat--primary', false)
        ->assertSee('etat--empty', false)
        ->assertSee('di__age--red', false)
        ->assertSee('+ 1 autre compte-rendu');

    expect(PresentationDemande::etat(null)['classe'])->toBe('etat--empty')
        ->and(PresentationDemande::etat(new EtatTache(['libelle' => 'Libellé inventé']))['classe'])->toBe('etat--neutral')
        ->and(PresentationDemande::etat(new EtatTache(['libelle' => 'Terminé']))['clos'])->toBeTrue();
});
