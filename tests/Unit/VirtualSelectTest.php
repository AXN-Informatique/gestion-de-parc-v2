<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Virtual Select sur toutes les listes du back-office
|--------------------------------------------------------------------------
|
| resources/js/admin/setup/virtual-select.js transforme chaque <select> du
| back-office en Virtual Select habillé comme un .form-select. L'espace client
| (sans JavaScript applicatif) et les gabarits d'e-mail ne sont pas concernés.
|
*/

/**
 * Balises <select> des vues du back-office, par fichier.
 *
 * @return array<string, array<int, string>>
 */
function selectsDuBackOffice(): array
{
    $racine = dirname(__DIR__, 2).'/resources/views';
    $selects = [];

    $fichiers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racine));

    foreach ($fichiers as $fichier) {
        $chemin = str_replace($racine.'/', '', $fichier->getPathname());

        if (! str_ends_with($chemin, '.blade.php') || str_starts_with($chemin, 'espace-client/') || str_starts_with($chemin, 'emails/')) {
            continue;
        }

        preg_match_all('/<select\b.*?>/s', (string) file_get_contents($fichier->getPathname()), $balises);

        if ($balises[0] !== []) {
            $selects[$chemin] = $balises[0];
        }
    }

    return $selects;
}

it('ne laisse plus aucune liste du back-office sur select2', function (): void {
    foreach (selectsDuBackOffice() as $chemin => $balises) {
        foreach ($balises as $balise) {
            expect($balise)->not->toMatch('/class="[^"]*\bselect2\b/', $chemin);
        }
    }
});

it('réserve l’exclusion de Virtual Select aux cas documentés', function (): void {
    $exclusions = [];

    foreach (selectsDuBackOffice() as $chemin => $balises) {
        foreach ($balises as $balise) {
            if (str_contains($balise, 'data-virtual-select="off"')) {
                $exclusions[] = $chemin;
            }
        }
    }

    // Recherche d'adresse BAN (select2, recherche distante) ; listes des
    // modales Livewire, reliées par virtualSelect.lier() et non par le script
    // global (elles perdraient leur lien avec Livewire).
    expect(array_values(array_unique($exclusions)))->toEqualCanonicalizing([
        'admin/parameters/app-settings/partials/tab/contact-details/coordonnees.blade.php',
        'livewire/ajout-client-modal.blade.php',
        'livewire/partials/champs-compte-rendu.blade.php',
        'livewire/envoi-fiche-intervention-modal.blade.php',
    ]);
});
