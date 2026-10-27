<?php

declare(strict_types=1);

namespace App\Http\Middleware\Headers;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute l'en-tête HTTP "Strict-Transport-Security" (HSTS) à la réponse.
 *
 * Cela ne remplace pas pour autant une vraie redirection au niveau du serveur.
 * Mais cela fait plaisir aux "experts sécurité" que la directive soit présente.
 *
 * Doc et valeurs possibles :
 * https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Strict-Transport-Security
 *
 * Note : 31536000 = 1 an
 */
final class AddHstsHeader
{
    /**
     * Valeur de l'en-tête HTTP "Strict-Transport-Security" (HSTS)
     */
    public const string HSTS_VALUE = 'max-age=31536000; includeSubdomains';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set(
            key: 'Strict-Transport-Security',
            values: self::HSTS_VALUE,
        );

        return $response;
    }
}
