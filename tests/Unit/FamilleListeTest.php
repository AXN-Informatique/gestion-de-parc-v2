<?php

declare(strict_types=1);

use App\Enums\FamilleListe;

/*
|--------------------------------------------------------------------------
| Familles de la table générique des listes
|--------------------------------------------------------------------------
|
| Verrouille les décisions prises sur le référentiel « gestion de parc »
| (references/gestion-de-parc/ANALYSE-PARAMETRES.md § 6) :
|  - D5 : les familles mortes `type_immobilisation` et `immo_absence` ne sont
|    pas reprises (14 familles au lieu des 16 constatées en base) ;
|  - D4 : les valeurs sont normalisées en minuscules, alors que le legacy
|    mélangeait `Marque`, `Etat_tache`, `Protocole` et des minuscules.
|
*/

it('fige les 14 familles retenues', function (): void {
    expect(FamilleListe::cases())->toHaveCount(14);
});

it('n’expose pas les familles mortes du legacy', function (): void {
    $valeurs = array_column(FamilleListe::cases(), 'value');

    expect($valeurs)->not->toContain('type_immobilisation')
        ->and($valeurs)->not->toContain('immo_absence');
});

it('normalise les valeurs de famille en minuscules', function (): void {
    foreach (FamilleListe::cases() as $famille) {
        expect($famille->value)->toBe(mb_strtolower($famille->value));
    }
});

it('conserve la valeur legacy des familles renommées', function (): void {
    expect(FamilleListe::Marque->familleLegacy())->toBe('Marque')
        ->and(FamilleListe::EtatTache->familleLegacy())->toBe('Etat_tache')
        ->and(FamilleListe::Protocole->familleLegacy())->toBe('Protocole')
        ->and(FamilleListe::Os->familleLegacy())->toBe('os');
});

it('déclare toutes les colonnes qui référencent une famille', function (): void {
    foreach (FamilleListe::cases() as $famille) {
        expect($famille->references())->not->toBeEmpty();

        foreach ($famille->references() as $reference) {
            expect($reference)->toHaveKeys(['table', 'colonne', 'legacy']);
        }
    }
});

it('déclare les quatre colonnes qui référencent la famille marque', function (): void {
    // t09_ecran, t11_imprimante_modele, t13_peripherique, t14_poste_modele
    expect(FamilleListe::Marque->references())->toHaveCount(4);
});

it('expose un libellé pour chaque famille', function (): void {
    foreach (FamilleListe::cases() as $famille) {
        expect($famille->libelle())->not->toBeEmpty();
    }

    expect(FamilleListe::options())->toHaveCount(14);
});
