<?php

declare(strict_types=1);

use App\Models\Client;

/*
|--------------------------------------------------------------------------
| Liste des postes d'un client (admin)
|--------------------------------------------------------------------------
|
| Le filtre « Processeur » de la recherche avancée référence tout le
| référentiel (400+ entrées) : sans select2, c'est un <select> natif
| impossible à parcourir. Couvre juste la présence du hook JS, pas le
| comportement de la librairie elle-même.
|
*/

it('active select2 sur les filtres de référentiel de la recherche avancée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $content = $this->get(route('admin.clients.postes.list', $client))
        ->assertSuccessful()
        ->getContent();

    expect(substr_count($content, 'select2'))->toBeGreaterThanOrEqual(4);
});

it('affiche des libellés traduits sur les boutons de recherche avancée et de réinitialisation', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();

    $this->get(route('admin.clients.postes.list', $client).'?s[q]=x')
        ->assertSuccessful()
        ->assertSee(trans('search-helpers::search.advanced'), false)
        ->assertDontSee('search-helpers::', false);
});
