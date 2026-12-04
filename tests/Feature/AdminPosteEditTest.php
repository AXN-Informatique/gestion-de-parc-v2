<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Imprimante;
use App\Models\Marque;
use App\Models\Peripherique;
use App\Models\Poste;
use App\Models\TypePeripherique;

/*
|--------------------------------------------------------------------------
| Fiche poste (modification) : sélecteur à étiquettes des associations
|--------------------------------------------------------------------------
|
| Les cases à cocher des blocs d'association sont remplacées par un sélecteur
| à étiquettes (catégorie puis éléments). Le POST est inchangé (ids[],
| locale[]) : ces tests vérifient le rendu initial et la compatibilité.
|
*/

it('affiche les périphériques rattachés en étiquettes, découpés en catégorie et élément', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();

    $peripherique = Peripherique::factory()->create([
        'type_id' => TypePeripherique::factory()->create(['libelle' => 'Station d’accueil'])->id,
        'marque_id' => Marque::factory()->create(['libelle' => 'Dell'])->id,
    ]);
    $poste->peripheriques()->attach($peripherique);

    $this->get(route('admin.clients.postes.edit', [$client, $poste]))
        ->assertOk()
        ->assertSee('data-tag-picker', false)
        ->assertSee('data-tag-picker-categorie', false)
        ->assertSee('<span class="tag-picker__tag-category">Station d’accueil</span>', false)
        ->assertSee('<span class="tag-picker__tag-label">Dell</span>', false)
        ->assertSee('<input type="hidden" name="ids[]" value="'.$peripherique->id.'" />', false)
        ->assertDontSee('type="checkbox" name="ids[]"', false);
});

it('enregistre toujours les périphériques à partir de ids[]', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();
    [$garde, $retire] = Peripherique::factory()->count(2)->create();
    $nouveau = Peripherique::factory()->create();
    $poste->peripheriques()->attach([$garde->id, $retire->id]);

    $this->put(route('admin.clients.postes.peripheriques.update', [$client, $poste]), [
        'ids' => [$garde->id, $nouveau->id],
    ])->assertRedirect();

    expect($poste->peripheriques()->pluck('peripheriques.id')->sort()->values()->all())
        ->toBe(collect([$garde->id, $nouveau->id])->sort()->values()->all());
});

it('rend la bascule « Locale » des imprimantes et enregistre toujours ids[] et locale[]', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();
    $locale = Imprimante::factory()->for($client)->create();
    $reseau = Imprimante::factory()->for($client)->create();
    $poste->imprimantes()->attach($locale->id, ['est_locale' => true]);

    $this->get(route('admin.clients.postes.edit', [$client, $poste]))
        ->assertOk()
        ->assertSee('<input type="hidden" name="locale[]" value="'.$locale->id.'" />', false)
        ->assertDontSee('type="checkbox" name="locale[]"', false);

    $this->put(route('admin.clients.postes.imprimantes.update', [$client, $poste]), [
        'ids' => [$locale->id, $reseau->id],
        'locale' => [$reseau->id],
    ])->assertRedirect();

    $pivots = $poste->imprimantes()->get()->mapWithKeys(
        fn (Imprimante $imprimante): array => [$imprimante->id => (bool) $imprimante->pivot->est_locale],
    )->all();

    expect($pivots)->toBe([$locale->id => false, $reseau->id => true]);
});

it('affiche toujours le formulaire de création avec le partial partagé', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.postes.create', $client))
        ->assertOk()
        ->assertSee('name="numero_serie"', false)
        ->assertSee('poste-form__actions', false);
});

it('propose l’ajout d’une configuration réseau dans une modale', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();

    $this->get(route('admin.clients.postes.edit', [$client, $poste]))
        ->assertOk()
        ->assertSee('data-bs-target="#poste-protocoles-modal-create"', false)
        ->assertSee('id="poste-protocoles-modal-create"', false)
        ->assertSee('<form method="POST" action="'.route('admin.clients.postes.protocoles.store', [$client, $poste]).'"', false)
        ->assertDontSee('btn btn-outline-primary btn-sm" href', false);
});

it('rouvre la modale de configuration réseau après une erreur de validation', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();
    $edit = route('admin.clients.postes.edit', [$client, $poste]);

    $this->from($edit)
        ->post(route('admin.clients.postes.protocoles.store', [$client, $poste]), ['_modal' => 'poste-protocole-create'])
        ->assertRedirect($edit)
        ->assertSessionHasErrors('protocole_id');

    $this->get($edit)
        ->assertOk()
        ->assertSee("getElementById('poste-protocoles-modal-create')", false);
});
