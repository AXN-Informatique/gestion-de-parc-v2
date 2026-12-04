<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Tom Select sur toutes les listes du back-office
|--------------------------------------------------------------------------
|
| resources/js/admin/setup/tom-select.js transforme chaque <select> du
| back-office en Tom Select habillé comme un .form-select ; les listes des
| composants Livewire passent par <x-liste-livewire>. L'espace client (sans
| JavaScript applicatif) et les gabarits d'e-mail ne sont pas concernés.
|
*/

/**
 * Contenu des vues du back-office, par fichier.
 *
 * @return array<string, string>
 */
function vuesDuBackOffice(): array
{
    $racine = dirname(__DIR__, 2).'/resources/views';
    $vues = [];

    $fichiers = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racine));

    foreach ($fichiers as $fichier) {
        $chemin = str_replace($racine.'/', '', $fichier->getPathname());

        if (! str_ends_with($chemin, '.blade.php') || str_starts_with($chemin, 'espace-client/') || str_starts_with($chemin, 'emails/')) {
            continue;
        }

        $vues[$chemin] = (string) file_get_contents($fichier->getPathname());
    }

    return $vues;
}

/**
 * Balises <select> des vues du back-office, par fichier.
 *
 * @return array<string, array<int, string>>
 */
function selectsDuBackOffice(): array
{
    $selects = [];

    foreach (vuesDuBackOffice() as $chemin => $contenu) {
        preg_match_all('/<select\b.*?>/s', $contenu, $balises);

        if ($balises[0] !== []) {
            $selects[$chemin] = $balises[0];
        }
    }

    return $selects;
}

it('ne laisse plus aucune trace de select2 ni de Virtual Select', function (): void {
    foreach (vuesDuBackOffice() as $chemin => $contenu) {
        expect($contenu)
            ->not->toMatch('/class="[^"]*\bselect2\b/', $chemin)
            ->not->toContain('virtualSelect', $chemin)
            ->not->toContain('data-virtual-select', $chemin)
            ->not->toContain('data-vs-', $chemin);
    }

    $racine = dirname(__DIR__, 2);
    $paquets = json_decode((string) file_get_contents($racine.'/package.json'), true);
    $dependances = array_merge($paquets['dependencies'] ?? [], $paquets['devDependencies'] ?? []);

    expect($dependances)
        ->toHaveKey('tom-select')
        ->not->toHaveKey('select2')
        ->not->toHaveKey('select2-bootstrap-5-theme')
        ->not->toHaveKey('virtual-select-plugin');
});

it('réserve l’exclusion de Tom Select aux cas documentés', function (): void {
    $exclusions = [];

    foreach (selectsDuBackOffice() as $chemin => $balises) {
        foreach ($balises as $balise) {
            if (str_contains($balise, 'data-tom-select="off"')) {
                $exclusions[] = $chemin;
            }
        }
    }

    // Recherche d'adresse BAN (recherche distante, address/autocompletion.js) ;
    // composant <x-liste-livewire> (relié par tomSelect.lier()) ; sélecteur à
    // étiquettes de la fiche poste (tag-picker.js) ; critères de l'export
    // heures client (listes natives remplies par exports.js).
    expect(array_values(array_unique($exclusions)))->toEqualCanonicalizing([
        'admin/parameters/app-settings/partials/tab/contact-details/coordonnees.blade.php',
        'admin/clients/postes/partials/association.blade.php',
        'admin/exports/partials/criteres-heures-client.blade.php',
        'components/liste-livewire.blade.php',
    ]);
});

it('relie les listes des composants Livewire par <x-liste-livewire>', function (): void {
    foreach (vuesDuBackOffice() as $chemin => $contenu) {
        if (! str_starts_with($chemin, 'livewire/')) {
            continue;
        }

        expect($contenu)->not->toMatch('/<select\b/', $chemin);
    }
});
