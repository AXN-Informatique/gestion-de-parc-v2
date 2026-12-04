<?php

declare(strict_types=1);

use App\Livewire\AjoutDemandeInterventionModal;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Imprimante;
use App\Models\Intervention;
use App\Models\Poste;
use App\Models\Service;
use App\Models\Site;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Demandes d'intervention et interventions (admin) — corrections du 2026-09-23
|--------------------------------------------------------------------------
|
| Couvre 3 des 5 régressions relevées par l'audit champ par champ du domaine
| « Tâches / Interventions » (doc/migration-laravel/06-verification-champs-
| validation.md du dépôt gestion-de-parc) : la validation client ne doit plus
| être modifiable ni écrasée depuis l'admin, et un service/site archivé ne
| doit plus être effacé silencieusement au réenregistrement.
|
*/

it('n’affiche aucun champ pour modifier la validation client depuis l’admin', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create(['validee_par_administrateur' => true]);

    $this->get(route('admin.clients.demandes-interventions.edit', [$client, $demande]))
        ->assertSuccessful()
        ->assertDontSee('name="validee_par_administrateur"', false)
        ->assertSee('Validée par l’administrateur client');
});

it('ne modifie jamais la validation client en enregistrant le formulaire admin', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create(['validee_par_administrateur' => true]);

    $this->put(route('admin.clients.demandes-interventions.update', [$client, $demande]), [
        'date_demande' => now()->toDateString(),
        'titre' => 'Titre modifié',
    ])->assertRedirect();

    expect($demande->refresh()->validee_par_administrateur)->toBeTrue();
});

it('pré-remplit « Mineur » et la date du jour à la création, comme le legacy', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Livewire::test(AjoutDemandeInterventionModal::class, ['client' => Client::factory()->create()])
        ->assertSet('champs.objet', 'Mineur')
        ->assertSet('champs.date_demande', now()->toDateString())
        ->assertSee('<option value="Mineur" selected', false);
});

it('propose un service archivé s’il est la valeur courante de la demande', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $service = Service::factory()->for($client)->trashed()->create(['nom' => 'Comptabilité (archivé)']);
    $demande = DemandeIntervention::factory()->for($client)->create(['service_id' => $service->id]);

    $this->get(route('admin.clients.demandes-interventions.edit', [$client, $demande]))
        ->assertSuccessful()
        ->assertSee('Comptabilité (archivé)');
});

it('propose un site archivé s’il est la valeur courante de l’intervention', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $site = Site::factory()->for($client)->trashed()->create(['nom' => 'Site secondaire (archivé)']);
    $demande = DemandeIntervention::factory()->for($client)->create();
    $intervention = Intervention::factory()->for($demande)->create(['site_id' => $site->id]);

    $this->get(route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]))
        ->assertSuccessful()
        ->assertSee('Site secondaire (archivé)');
});

it('porte la structure Horizon de l’édition sans aucun bloc de démonstration', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $demande = DemandeIntervention::factory()->for($client)->create();

    $this->get(route('admin.clients.demandes-interventions.edit', [$client, $demande]))
        ->assertSuccessful()
        ->assertSee('card-facts', false)
        ->assertSee('sticky-identity', false)
        ->assertSee('form-savebar', false)
        ->assertDontSee('Démo')
        ->assertDontSee('badge-demo');
});

it('n’affiche ni durée totale ni validation client à la création', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Livewire::test(AjoutDemandeInterventionModal::class, ['client' => Client::factory()->create()])
        ->assertDontSee('Temps total')
        ->assertDontSee('Validation client');
});

it('n’active que la liste d’éléments du type de matériel choisi', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();
    $demande = DemandeIntervention::factory()->for($client)->create([
        'elementable_type' => Poste::class,
        'elementable_id' => $poste->id,
    ]);

    $contenu = $this->get(route('admin.clients.demandes-interventions.edit', [$client, $demande]))
        ->assertSuccessful()
        ->getContent();

    // Balise d'ouverture du <select> d'un type donné (les attributs ne contiennent jamais « > »)
    $balise = fn (string $type): string => preg_match(
        '/<select[^>]*data-element-select="'.preg_quote($type, '/').'"[^>]*>/',
        $contenu,
        $correspondance,
    ) ? $correspondance[0] : '';

    expect($balise(Poste::class))
        ->not->toContain('d-none')
        ->not->toContain('disabled');
    expect($balise(Imprimante::class))
        ->toContain('d-none')
        ->toContain('disabled');
});
