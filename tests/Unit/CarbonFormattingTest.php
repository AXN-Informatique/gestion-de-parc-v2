<?php

declare(strict_types=1);

use Carbon\Carbon;

/*
|--------------------------------------------------------------------------
| Formatage des dates
|--------------------------------------------------------------------------
|
| Règle du projet : l'affichage utilisateur passe par isoFormat() avec les
| macros Moment.js (L, LL, LLL, LT), jamais par translatedFormat() ni par
| format('d/m/Y'). format() reste réservé aux formats techniques.
|
*/

beforeEach(function (): void {
    Carbon::setLocale('fr');
    $this->date = Carbon::create(2025, 1, 15, 14, 30, 45);
});

it('formate une date courte avec la macro L', function (): void {
    expect($this->date->isoFormat('L'))->toBe('15/01/2025');
});

it('formate une date longue avec la macro LL', function (): void {
    expect($this->date->isoFormat('LL'))->toBe('15 janvier 2025');
});

it('formate une heure avec la macro LT', function (): void {
    expect($this->date->isoFormat('LT'))->toBe('14:30');
});

it('formate un mois et une année en toutes lettres', function (): void {
    expect($this->date->isoFormat('MMMM YYYY'))->toBe('janvier 2025');
});

it('conserve format() pour les usages techniques', function (): void {
    expect($this->date->format('Y-m-d'))->toBe('2025-01-15')
        ->and($this->date->format('Y-m'))->toBe('2025-01')
        ->and($this->date->format('Y-m-d H:i:s'))->toBe('2025-01-15 14:30:45');
});

it('compare des jours calendaires plutôt que des durées', function (): void {
    // Carbon 3 renvoie des floats signés : diffInDays() entre 19h38 et 08h le
    // lendemain vaut 0.52, tronqué à 0. Comparer les jours sans les heures.
    $soir = Carbon::create(2025, 2, 28, 19, 38);
    $matin = Carbon::create(2025, 3, 1, 8, 0);

    expect((int) abs($soir->diffInDays($matin)))->toBe(0)
        ->and((int) abs($soir->startOfDay()->diffInDays($matin->startOfDay())))->toBe(1);
});
