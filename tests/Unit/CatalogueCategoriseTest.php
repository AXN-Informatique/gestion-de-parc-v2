<?php

declare(strict_types=1);

use App\View\CatalogueCategorise;

it('découpe les libellés en catégorie et élément sur le premier « - »', function (): void {
    $catalogue = CatalogueCategorise::depuis([
        3 => 'Station d\'accueil - Dell',
        5 => 'Scanner - Canon - LiDE 300',
        7 => 'Webcam',
    ]);

    expect($catalogue['categorise'])->toBeTrue()
        ->and($catalogue['categories'])->toBe(['Scanner', 'Station d\'accueil', 'Autres'])
        ->and($catalogue['entrees'])->toBe([
            ['id' => '3', 'categorie' => 'Station d\'accueil', 'libelle' => 'Dell', 'complet' => 'Station d\'accueil - Dell'],
            ['id' => '5', 'categorie' => 'Scanner', 'libelle' => 'Canon - LiDE 300', 'complet' => 'Scanner - Canon - LiDE 300'],
            ['id' => '7', 'categorie' => 'Autres', 'libelle' => 'Webcam', 'complet' => 'Webcam'],
        ]);
});

it('ne catégorise pas un catalogue sans séparateur', function (): void {
    $catalogue = CatalogueCategorise::depuis([1 => 'Realtek', 2 => 'Office 2021 — ABC-123']);

    expect($catalogue['categorise'])->toBeFalse()
        ->and($catalogue['categories'])->toBe([])
        ->and(array_column($catalogue['entrees'], 'categorie'))->toBe([null, null]);
});
