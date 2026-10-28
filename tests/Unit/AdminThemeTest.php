<?php

declare(strict_types=1);

use App\Enums\AdminTheme;

/*
|--------------------------------------------------------------------------
| Thèmes d'interface du back-office
|--------------------------------------------------------------------------
|
| Les valeurs de l'enum sont les clés [data-theme] de _themes.scss : ces tests
| verrouillent leur correspondance, le libellé et le mode de couleur de chaque
| thème, et le repli sur Horizon pour toute valeur absente ou inconnue.
|
*/

it('expose les six thèmes, Horizon par défaut', function (): void {
    expect(array_map(fn (AdminTheme $theme): string => $theme->value, AdminTheme::cases()))
        ->toBe(['horizon', 'ardoise', 'papier', 'nuit', 'contraste', 'prune'])
        ->and(AdminTheme::default())->toBe(AdminTheme::Horizon);
});

it('donne un libellé français et un mode de couleur à chaque thème', function (AdminTheme $theme): void {
    expect($theme->libelle())->not->toBeEmpty()
        ->and($theme->colorMode())->toBeIn(['light', 'dark']);
})->with(AdminTheme::cases());

it('ne passe en mode sombre que pour Nuit', function (): void {
    $sombres = array_filter(AdminTheme::cases(), fn (AdminTheme $theme): bool => $theme->colorMode() === 'dark');

    expect($sombres)->toBe([3 => AdminTheme::Nuit]);
});

it('liste les thèmes valeur => libellé', function (): void {
    expect(AdminTheme::options())->toHaveCount(6)
        ->and(AdminTheme::options()['nuit'])->toBe('Nuit');
});

it('retombe sur Horizon pour une valeur absente ou inconnue', function (?string $stored): void {
    expect(AdminTheme::fromStored($stored))->toBe(AdminTheme::Horizon);
})->with([null, '', 'inconnu', 'NUIT']);

it('reconnaît une valeur enregistrée', function (): void {
    expect(AdminTheme::fromStored('prune'))->toBe(AdminTheme::Prune);
});

it('reste synchronisé avec les thèmes déclarés dans _themes.scss', function (AdminTheme $theme): void {
    $scss = (string) file_get_contents(dirname(__DIR__, 2).'/resources/sass/admin/horizon/_themes.scss');

    $declared = $theme === AdminTheme::Horizon
        ? str_contains($scss, '[data-theme="horizon"]')
        : preg_match('/^    '.$theme->value.': \(/m', $scss) === 1;

    expect($declared)->toBeTrue();
})->with(AdminTheme::cases());
