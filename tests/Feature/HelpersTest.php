<?php

declare(strict_types=1);

use App\Services\Settings\AppSettings;

/*
|--------------------------------------------------------------------------
| Helpers de l'application
|--------------------------------------------------------------------------
|
| Les helpers de app/helpers.php sont chargés via l'autoload « files » de
| composer.json et sont donc disponibles partout dans l'application.
|
*/

describe('settings()', function (): void {
    it('retourne le service quand aucune clé n’est passée', function (): void {
        expect(settings())->toBeInstanceOf(AppSettings::class);
    });

    it('retourne la valeur d’une clé enregistrée', function (): void {
        app(AppSettings::class)->put(['ville' => 'Blois']);

        expect(settings('ville'))->toBe('Blois');
    });

    it('retourne la valeur par défaut pour une clé absente', function (): void {
        expect(settings('cle_inexistante', 'valeur-par-defaut'))
            ->toBe('valeur-par-defaut');
    });
});
