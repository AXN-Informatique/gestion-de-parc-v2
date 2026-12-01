<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Poste;

/*
|--------------------------------------------------------------------------
| Liste des postes d'un client (admin)
|--------------------------------------------------------------------------
|
| Le filtre « Processeur » de la recherche avancée référence tout le
| référentiel (400+ entrées) : il passe, comme toutes les listes du
| back-office, par Virtual Select (recherche intégrée), appliqué globalement
| par resources/js/admin/setup/virtual-select.js. Couvre juste le markup
| attendu par ce script, pas le comportement de la librairie elle-même.
|
*/

it('rend les filtres de référentiel en listes standard, prises en charge par Virtual Select', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $content = $this->get(route('admin.clients.postes.list', $client))
        ->assertSuccessful()
        ->getContent();

    expect(substr_count($content, '<select'))->toBeGreaterThanOrEqual(4)
        ->and($content)->not->toContain('data-virtual-select="off"')
        ->and($content)->not->toMatch('/<select[^>]*class="[^"]*select2/');
});

it('affiche des libellés traduits sur les boutons de recherche avancée et de réinitialisation', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.postes.list', $client).'?s[q]=x')
        ->assertSuccessful()
        ->assertSee(trans('search-helpers::search.advanced'), false)
        ->assertDontSee('search-helpers::', false);
});

it('affiche le pied commun sur la liste et sur les archives des postes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    Poste::factory()->for($client)->create(['nom' => 'Poste témoin']);
    Poste::factory()->for($client)->trashed()->create(['nom' => 'Poste archivé témoin']);

    $this->get(route('admin.clients.postes.list', $client))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="Poste témoin"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');

    $this->get(route('admin.clients.postes.archives', $client))
        ->assertSuccessful()
        ->assertSee('title="Poste archivé témoin"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
});
