<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Groupes de champs Bootstrap (.input-group)
|--------------------------------------------------------------------------
|
| Bootstrap arrondit les coins d'un groupe d'après la position des enfants
| (:last-child, ou :nth-last-child(n+3) avec .has-validation), pas d'après
| leur visibilité. Deux façons de décoller un champ de son addon (« mois »,
| « € HT »…) :
| - `has-validation` posée en dur alors que le .invalid-feedback n'est rendu
|   qu'en cas d'erreur (@error) ;
| - un addon masqué (d-none responsive, wire:loading, x-show) qui reste le
|   dernier enfant du groupe.
|
*/

/**
 * Contenu des vues Blade, par chemin relatif.
 *
 * @return array<string, string>
 */
function vuesBlade(): array
{
    $racine = dirname(__DIR__, 2).'/resources/views';
    $vues = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racine)) as $fichier) {
        if (str_ends_with($fichier->getPathname(), '.blade.php')) {
            $vues[str_replace($racine.'/', '', $fichier->getPathname())] = (string) file_get_contents($fichier->getPathname());
        }
    }

    return $vues;
}

it('ne pose jamais has-validation en dur sur un groupe de champs', function (): void {
    $fautifs = array_keys(array_filter(
        vuesBlade(),
        fn (string $contenu): bool => preg_match('/class="[^"]*\bhas-validation\b/', $contenu) === 1,
    ));

    expect($fautifs)->toBe([]);
});

it('ne masque jamais un addon de groupe de champs', function (): void {
    $addonMasque = '/<(?:span|div|button)\b(?=[^>]*\binput-group-text\b)(?=[^>]*(?:\bd-none\b|\bwire:loading\b|\bx-show\b))[^>]*>/s';

    $fautifs = array_keys(array_filter(
        vuesBlade(),
        fn (string $contenu): bool => preg_match($addonMasque, $contenu) === 1,
    ));

    expect($fautifs)->toBe([]);
});
