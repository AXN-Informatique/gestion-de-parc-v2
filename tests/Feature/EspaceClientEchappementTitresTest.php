<?php

declare(strict_types=1);

use App\Enums\TypeParametreSimple;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Models\Marque;
use App\Models\Poste;
use App\Models\Procedure;

/*
| Les layouts rendent `title` et `titlePageComplement` en `{!! !!}` :
| toute valeur saisie doit y arriver déjà échappée par `e()`.
*/

it('échappe le numéro et l’intitulé du contrat dans le titre de la fiche client', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'numero_contrat' => 'CM-<b>1</b>',
        'intitule' => '</p><script>alert(1)</script>',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('CM-<b>1</b>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('échappe le titre d’une procédure dans la balise title', function (): void {
    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->visibleClient()->create([
        'titre' => '</title><script>alert(1)</script>',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.show', $procedure))
        ->assertSuccessful()
        ->assertDontSee('</title><script>alert(1)</script>', false);
});

it('échappe le nom ou le libellé des fiches du parc dans la balise title', function (string $modele, string $champ, string $route): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $element = $modele::factory()->for($client)->create([$champ => '</title><script>alert(1)</script>']);

    $this->actingAs($client, 'client')
        ->get(route($route, $element))
        ->assertSuccessful()
        ->assertDontSee('</title><script>alert(1)</script>', false);
})->with([
    'poste' => [Poste::class, 'nom', 'espace-client.postes.show'],
    'imprimante' => [Imprimante::class, 'nom', 'espace-client.imprimantes.show'],
    'élément réseau' => [ElementReseau::class, 'libelle', 'espace-client.elements-reseau.show'],
    'élément télécom' => [ElementTelecom::class, 'libelle', 'espace-client.elements-telecom.show'],
]);

it('échappe le libellé de l’élément dans le titre de la page de remplacement (admin)', function (): void {
    actingAsUserWith(['access admin', 'manage parameters']);
    $marque = Marque::factory()->trashed()->create(['libelle' => '</title><script>alert(1)</script>']);

    $this->get(route('admin.parameters.referentiel.parametres-simples.replace', [
        'parametre' => TypeParametreSimple::Marque,
        'element' => $marque->id,
    ]))
        ->assertSuccessful()
        ->assertDontSee('</title><script>alert(1)</script>', false);
});
