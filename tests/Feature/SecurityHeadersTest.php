<?php

declare(strict_types=1);

use App\Http\Middleware\Headers\AddHstsHeader;
use App\Http\Middleware\Headers\AddReferrerPolicyHeader;
use App\Http\Middleware\Headers\AddSecurityHeaders;
use App\Http\Middleware\Headers\RemoveHeaders;

/*
|--------------------------------------------------------------------------
| En-têtes de sécurité
|--------------------------------------------------------------------------
|
| Les middlewares d'en-têtes sont enregistrés globalement dans
| bootstrap/app.php. La CSP est volontairement absente (audit préalable
| requis) : voir ARCHITECTURE.md.
|
*/

it('ajoute l’en-tête HSTS', function (): void {
    $this->get('/')->assertHeader('Strict-Transport-Security', AddHstsHeader::HSTS_VALUE);
});

it('ajoute les en-têtes de sécurité', function (): void {
    $response = $this->get('/');

    $response
        ->assertHeader('X-Content-Type-Options', AddSecurityHeaders::X_CONTENT_TYPE_OPTIONS)
        ->assertHeader('X-Frame-Options', AddSecurityHeaders::X_FRAME_OPTIONS)
        ->assertHeader('Permissions-Policy', AddSecurityHeaders::PERMISSIONS_POLICY);
});

it('ajoute l’en-tête Referrer-Policy sur le groupe web', function (): void {
    $this->get('/')->assertHeader(
        'Referrer-Policy',
        AddReferrerPolicyHeader::REFERRER_POLICY_DEFAULT_VALUE
    );
});

it('retire les en-têtes qui exposent la stack technique', function (): void {
    $response = $this->get('/');

    foreach (RemoveHeaders::HEADERS_TO_REMOVE as $header) {
        $response->assertHeaderMissing($header);
    }
});

it('n’expose pas de Content-Security-Policy', function (): void {
    // La CSP est volontairement absente : sa mise en place nécessite un audit
    // préalable (ARCHITECTURE.md). Ce test documente ce choix : s'il casse,
    // c'est que la CSP a été ajoutée — mettre à jour la documentation.
    $this->get('/')->assertHeaderMissing('Content-Security-Policy');
});
