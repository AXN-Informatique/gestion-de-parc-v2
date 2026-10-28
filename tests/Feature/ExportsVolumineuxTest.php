<?php

declare(strict_types=1);

use App\Models\Poste;

/*
|--------------------------------------------------------------------------
| Exports tableur volumineux
|--------------------------------------------------------------------------
|
| Les exports « temps d'intervention » et « parc de postes » portent sur tout
| l'historique : PhpSpreadsheet garde les cellules en mémoire et dépasse les
| 128 Mo / 30 s de PHP-FPM, d'où une erreur 500 côté navigateur. Les
| contrôleurs relèvent donc les limites pour leur seule requête.
*/

function limiteMemoireEnOctets(): int
{
    $valeur = (string) ini_get('memory_limit');

    return (int) $valeur * match (strtoupper(substr($valeur, -1))) {
        'G' => 1024 ** 3,
        'M' => 1024 ** 2,
        'K' => 1024,
        default => 1,
    };
}

it('livre le fichier xlsx des temps d’intervention avec une mémoire relevée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $response = $this->get(route('admin.clients.export-temps-interventions'));

    $response->assertOk();
    $response->assertDownload('temps-interventions.xlsx');
    expect($response->headers->get('content-type'))->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and(limiteMemoireEnOctets())->toBeGreaterThanOrEqual(1024 ** 3);
});

it('livre le fichier xlsx du parc de postes avec une mémoire relevée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Poste::factory()->create();

    $response = $this->get(route('admin.clients.export-postes-transversal'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and(limiteMemoireEnOctets())->toBeGreaterThanOrEqual(512 * 1024 ** 2);
});
