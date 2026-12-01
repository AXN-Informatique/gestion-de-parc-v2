<?php

declare(strict_types=1);

use App\Enums\TypeParametreSimple;
use App\Models\Ecran;
use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\Poste;
use App\Models\PosteProtocole;
use App\Models\Protocole;
use App\Models\TypePoste;
use App\Models\TypePosteAvecEcran;
use App\Services\Parametres\DedoublonnageParametresSimples;

/*
|--------------------------------------------------------------------------
| Fusion des doublons des paramètres simples hérités du legacy
|--------------------------------------------------------------------------
|
| Le legacy laissait saisir plusieurs fois le même libellé (`MGE` ×9,
| `ASUS`/`Asus`…). Une seule copie est conservée et toutes les fiches lui sont
| rattachées.
|
*/

it('compare les libellés sans tenir compte de la casse, des accents ni des espaces', function (): void {
    expect(DedoublonnageParametresSimples::cleDeComparaison('  Océ '))->toBe('oce')
        ->and(DedoublonnageParametresSimples::cleDeComparaison('Windows  Serveur'))->toBe(DedoublonnageParametresSimples::cleDeComparaison('windows serveur'))
        ->and(DedoublonnageParametresSimples::cleDeComparaison('Lexmarrk'))->not->toBe(DedoublonnageParametresSimples::cleDeComparaison('Lexmark'));
});

it('conserve la copie la plus utilisée et lui rattache les fiches des autres', function (): void {
    $peuUtilisee = Marque::factory()->create(['libelle' => 'Asus']);
    $plusUtilisee = Marque::factory()->create(['libelle' => 'ASUS']);
    $autre = Marque::factory()->create(['libelle' => 'Dell']);

    Ecran::factory()->count(2)->create(['marque_id' => $plusUtilisee->id]);
    $ecran = Ecran::factory()->create(['marque_id' => $peuUtilisee->id]);

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect($ecran->refresh()->marque_id)->toBe($plusUtilisee->id)
        ->and(Marque::withTrashed()->whereKey($peuUtilisee->id)->exists())->toBeFalse()
        ->and(Marque::withTrashed()->pluck('libelle', 'id')->all())->toBe([
            $plusUtilisee->id => 'ASUS',
            $autre->id => 'Dell',
        ]);
});

it('préfère une copie active à une copie archivée, puis la plus ancienne', function (): void {
    $archivee = Marque::factory()->trashed()->create(['libelle' => 'MGE']);
    $ancienne = Marque::factory()->create(['libelle' => 'MGE']);
    Marque::factory()->create(['libelle' => 'MGE']);

    Ecran::factory()->create(['marque_id' => $archivee->id]);

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect(Marque::withTrashed()->pluck('id')->all())->toBe([$ancienne->id])
        ->and(Ecran::query()->value('marque_id'))->toBe($ancienne->id);
});

it('nettoie les espaces parasites du libellé conservé et renumérote l’ordre', function (): void {
    TypePoste::factory()->ordonne(1)->create(['libelle' => 'PC']);
    $conserve = TypePoste::factory()->ordonne(3)->create(['libelle' => 'Slimline  ']);
    TypePoste::factory()->ordonne(2)->create(['libelle' => 'slimline']);
    TypePoste::factory()->ordonne(4)->create(['libelle' => 'Serveur']);

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect(TypePoste::query()->ordonnes()->pluck('ordre', 'libelle')->all())
        ->toBe(['PC' => 1, 'Slimline' => 2, 'Serveur' => 3])
        ->and($conserve->refresh()->libelle)->toBe('Slimline');
});

it('respecte l’unicité de la liste blanche « écran obligatoire »', function (): void {
    $conserve = TypePoste::factory()->create(['libelle' => 'Ecran']);
    $doublon = TypePoste::factory()->create(['libelle' => 'Ecran']);
    TypePosteAvecEcran::factory()->create(['type_poste_id' => $conserve->id]);
    TypePosteAvecEcran::factory()->create(['type_poste_id' => $doublon->id]);

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect(TypePosteAvecEcran::query()->pluck('type_poste_id')->all())->toBe([$conserve->id]);
});

it('respecte l’unicité des protocoles d’un poste', function (): void {
    $doublon = Protocole::factory()->create(['libelle' => 'TCP/IP']);
    // Plus de fiches que l'autre copie : c'est la copie conservée.
    $conserve = Protocole::factory()->create(['libelle' => 'tcp/ip']);
    $poste = Poste::factory()->create();
    $autrePoste = Poste::factory()->create();

    PosteProtocole::factory()->create(['poste_id' => $poste->id, 'protocole_id' => $doublon->id]);
    PosteProtocole::factory()->create(['poste_id' => $poste->id, 'protocole_id' => $conserve->id]);
    PosteProtocole::factory()->create(['poste_id' => $autrePoste->id, 'protocole_id' => $conserve->id]);
    PosteProtocole::factory()->create(['protocole_id' => $conserve->id]);
    $autrePosteAvecDoublon = Poste::factory()->create();
    PosteProtocole::factory()->create(['poste_id' => $autrePosteAvecDoublon->id, 'protocole_id' => $doublon->id]);

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect(PosteProtocole::query()->orderBy('poste_id')->pluck('protocole_id', 'poste_id')->all())
        ->toHaveCount(4)
        ->and(PosteProtocole::query()->where('protocole_id', '<>', $conserve->id)->exists())->toBeFalse()
        ->and(PosteProtocole::query()->where('poste_id', $autrePosteAvecDoublon->id)->value('protocole_id'))->toBe($conserve->id);
});

it('fusionne un modèle de poste qui entrerait en collision avec un modèle existant', function (): void {
    $conservee = Marque::factory()->create(['libelle' => 'ASUS']);
    $doublon = Marque::factory()->create(['libelle' => 'Asus']);
    $type = TypePoste::factory()->create();

    $modeleConserve = ModelePoste::factory()->create(['marque_id' => $conservee->id, 'type_poste_id' => $type->id, 'modele' => 'PRO5PS']);
    $modeleDoublon = ModelePoste::factory()->create(['marque_id' => $doublon->id, 'type_poste_id' => $type->id, 'modele' => 'PRO5PS']);
    $modeleUnique = ModelePoste::factory()->create(['marque_id' => $doublon->id, 'type_poste_id' => $type->id, 'modele' => 'X550']);
    Ecran::factory()->create(['marque_id' => $conservee->id]);

    $poste = Poste::factory()->create(['modele_poste_id' => $modeleDoublon->id]);

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect($poste->refresh()->modele_poste_id)->toBe($modeleConserve->id)
        ->and(ModelePoste::withTrashed()->whereKey($modeleDoublon->id)->exists())->toBeFalse()
        ->and($modeleUnique->refresh()->marque_id)->toBe($conservee->id)
        ->and(Marque::withTrashed()->pluck('id')->all())->toBe([$conservee->id]);
});

it('n’enregistre rien en simulation', function (): void {
    Marque::factory()->count(2)->create(['libelle' => 'MGE']);

    $this->artisan('parametres-simples:dedoublonner', ['--simulation' => true])
        ->expectsOutputToContain('Simulation')
        ->assertSuccessful();

    expect(Marque::query()->count())->toBe(2);

    $this->artisan('parametres-simples:dedoublonner')->assertSuccessful();

    expect(Marque::query()->count())->toBe(1);
});

it('fusionne une faute de frappe recensée dans le libellé correct, même moins utilisé', function (): void {
    $faute = Marque::factory()->create(['libelle' => 'Lexmarrk']);
    $correct = Marque::factory()->create(['libelle' => 'Lexmark']);
    Marque::factory()->create(['libelle' => 'Lexmar']);

    Ecran::factory()->count(2)->create(['marque_id' => $faute->id]);

    expect(DedoublonnageParametresSimples::estUneFaute(TypeParametreSimple::Marque, 'LEXMARRK'))->toBeTrue()
        ->and(DedoublonnageParametresSimples::estUneFaute(TypeParametreSimple::SystemeExploitation, 'Lexmarrk'))->toBeFalse();

    app(DedoublonnageParametresSimples::class)->dedoublonner();

    expect(Marque::withTrashed()->whereKey($faute->id)->exists())->toBeFalse()
        ->and(Ecran::query()->pluck('marque_id')->unique()->all())->toBe([$correct->id])
        ->and(Marque::query()->pluck('libelle')->sort()->values()->all())->toBe(['Lexmar', 'Lexmark']);
});
