<?php

declare(strict_types=1);

namespace App\Http\Middleware\Headers;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute des en-têtes HTTP de sécurité courants : X-Content-Type-Options (nosniff), X-Frame-Options (SAMEORIGIN, anti-clickjacking) et Permissions-Policy (API sensibles désactivées par défaut : caméra, micro, géolocalisation, paiement ; à assouplir au cas par cas).
 * Content-Security-Policy est volontairement absent : il demande un audit des sources autorisées (mix, tarteaucitron…) et un déploiement progressif (Report-Only puis enforcement).
 */
final class AddSecurityHeaders
{
    public const string X_CONTENT_TYPE_OPTIONS = 'nosniff';

    public const string X_FRAME_OPTIONS = 'SAMEORIGIN';

    public const string PERMISSIONS_POLICY = 'camera=(), microphone=(), geolocation=(), payment=(), usb=()';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set(
            key: 'X-Content-Type-Options',
            values: self::X_CONTENT_TYPE_OPTIONS,
        );

        $response->headers->set(
            key: 'X-Frame-Options',
            values: self::X_FRAME_OPTIONS,
        );

        $response->headers->set(
            key: 'Permissions-Policy',
            values: self::PERMISSIONS_POLICY,
        );

        return $response;
    }
}
