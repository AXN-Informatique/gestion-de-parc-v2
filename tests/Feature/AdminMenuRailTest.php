<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Rail de navigation : libellés accessibles
|--------------------------------------------------------------------------
|
| Replié, le rail masque visuellement les libellés de premier niveau sans les
| retirer du DOM. Chaque lien de premier niveau doit donc porter un
| « sb-nav-link-label » contenant son texte, lu par les lecteurs d'écran.
|
*/

/**
 * Retourne les libellés des liens de premier niveau visibles, ou null si le lien n'a pas de libellé.
 *
 * @return array<int, array{href: string, label: ?string}>
 */
function adminMenuRailLevelOneLinks(string $html): array
{
    $dom = new DOMDocument;

    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $links = $xpath->query(
        '//*[contains(concat(" ", normalize-space(@class), " "), " sb-sidenav-menu-level-1 ")]'
        .'/a[contains(concat(" ", normalize-space(@class), " "), " nav-link ")]'
    );

    $result = [];

    foreach ($links as $link) {
        $labels = $xpath->query('./span[contains(concat(" ", normalize-space(@class), " "), " sb-nav-link-label ")]', $link);
        $label = $labels->length > 0 ? trim($labels->item(0)->textContent) : null;

        $result[] = [
            'href' => $link->getAttribute('href'),
            'label' => $label,
        ];
    }

    return $result;
}

it('enveloppe le libellé de chaque lien de premier niveau visible dans sb-nav-link-label', function (): void {
    actingAsUserWith(['access admin', 'manage clients', 'manage parameters']);

    $html = $this->get(route('admin.dashboard'))->assertSuccessful()->getContent();

    $links = adminMenuRailLevelOneLinks($html);

    expect($links)->not->toBeEmpty();

    $sansLibelle = array_filter($links, fn (array $link): bool => $link['label'] === null || $link['label'] === '');

    expect(array_column($sansLibelle, 'href'))->toBeEmpty();
});

it('expose les libellés attendus du rail pour un utilisateur gérant clients et paramètres', function (): void {
    actingAsUserWith(['access admin', 'manage clients', 'manage parameters']);

    $labels = array_column(
        adminMenuRailLevelOneLinks($this->get(route('admin.dashboard'))->assertSuccessful()->getContent()),
        'label',
    );

    expect($labels)
        ->toContain(trans('navigation.dashboard'))
        ->toContain('Clients')
        ->toContain(trans('navigation.parameters'));
});

it('rend le libellé « Clients » dans un span sb-nav-link-label', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertSee('<span class="sb-nav-link-label">Clients</span>', false);
});
