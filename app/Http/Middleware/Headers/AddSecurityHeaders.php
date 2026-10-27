<?php

declare(strict_types=1);

namespace App\Http\Middleware\Headers;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute des en-têtes HTTP de sécurité courants à la réponse.
 *
 * - X-Content-Type-Options: nosniff
 *   Empêche le navigateur de deviner le MIME type d'une ressource.
 *
 * - X-Frame-Options: SAMEORIGIN
 *   Protège contre le clickjacking en interdisant l'embarquement du site
 *   dans une iframe servie depuis une autre origine.
 *
 * - Permissions-Policy
 *   Désactive par défaut l'accès aux API sensibles du navigateur (caméra,
 *   micro, géolocalisation, paiement). À assouplir au cas par cas si une
 *   feature légitime en a besoin.
 *
 * Note : Content-Security-Policy n'est volontairement pas posé ici. Il
 * nécessite un audit des sources autorisées (mix, tarteaucitron, etc.) et
 * un déploiement progressif (Report-Only puis enforcement).
 *
 * Doc :
 * https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers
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
