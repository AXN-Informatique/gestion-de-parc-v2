<?php

declare(strict_types=1);

use App\Enums\TypeParametreSimple;

/*
|--------------------------------------------------------------------------
| Paramètres simples du référentiel
|--------------------------------------------------------------------------
|
| Une famille de la table legacy `t00_liste` = un paramètre = une table.
| Verrouille les décisions prises sur le référentiel « gestion de parc »
| (references/gestion-de-parc/ANALYSE-PARAMETRES.md § 6) :
|  - D5 : les familles mortes `type_immobilisation` et `immo_absence` ne sont
|    pas reprises (14 paramètres au lieu des 16 familles constatées en base) ;
|  - D4 : la casse legacy des familles est conservée pour l'import.
|
*/

it('fige les 14 paramètres retenus', function (): void {
    expect(TypeParametreSimple::cases())->toHaveCount(14);
});

it('ne reprend pas les familles mortes du legacy', function (): void {
    $familles = array_map(
        static fn (TypeParametreSimple $type): string => mb_strtolower($type->familleLegacy()),
        TypeParametreSimple::cases(),
    );

    expect($familles)->not->toContain('type_immobilisation')
        ->and($familles)->not->toContain('immo_absence')
        ->and(array_unique($familles))->toHaveCount(14);
});

it('conserve la casse legacy des familles', function (): void {
    expect(TypeParametreSimple::Marque->familleLegacy())->toBe('Marque')
        ->and(TypeParametreSimple::EtatTache->familleLegacy())->toBe('Etat_tache')
        ->and(TypeParametreSimple::Protocole->familleLegacy())->toBe('Protocole')
        ->and(TypeParametreSimple::SystemeExploitation->familleLegacy())->toBe('os')
        ->and(TypeParametreSimple::ModePaiement->familleLegacy())->toBe('type_facturation');
});

it('associe à chaque paramètre son modèle et sa table', function (): void {
    foreach (TypeParametreSimple::cases() as $type) {
        $modele = $type->modele();

        expect($modele::type())->toBe($type)
            ->and((new $modele)->getTable())->toBe($type->table());
    }

    expect(array_unique(array_map(
        static fn (TypeParametreSimple $type): string => $type->table(),
        TypeParametreSimple::cases(),
    )))->toHaveCount(14);
});

it('déclare toutes les colonnes qui référencent un paramètre', function (): void {
    foreach (TypeParametreSimple::cases() as $type) {
        expect($type->references())->not->toBeEmpty();

        foreach ($type->references() as $reference) {
            expect($reference)->toHaveKeys(['table', 'colonne', 'legacy']);
        }
    }
});

it('déclare les quatre colonnes qui référencent une marque', function (): void {
    // t09_ecran, t11_imprimante_modele, t13_peripherique, t14_poste_modele
    expect(TypeParametreSimple::Marque->references())->toHaveCount(4);
});

it('regroupe les paramètres en quatre rubriques de menu', function (): void {
    $rubriques = TypeParametreSimple::parRubrique();

    expect(array_keys($rubriques))->toBe(['Matériel', 'Logiciels', 'Contrats', 'Interventions'])
        ->and(array_sum(array_map(count(...), $rubriques)))->toBe(14);

    foreach (TypeParametreSimple::cases() as $type) {
        expect($type->libelle())->not->toBeEmpty()
            ->and($type->libellePluriel())->not->toBe($type->libelle());
    }
});
