<?php

declare(strict_types=1);

namespace App\Http\Middleware\Headers;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permet de tenter de supprimer des en-têtes de réponse HTTP notamment pour des raisons de sécurité.
 *
 * "Tenter" car le serveur peux quand même rajouter par la suite (par exemple "server: nginx").
 *
 * D'ailleur cela devrait être prioritairement fait au niveau du serveur plutôt qu'ici.
 *
 * Par exemple il est possible de supprimer "X-Powered-By: PHP/8.2.19"
 * en mettant la valeur dans le PHP.ini expose_php = off
 * https://www.php.net/manual/en/ini.core.php#ini.expose-php
 */
final class RemoveHeaders
{
    /**
     * Liste des en-têtes de réponse HTTP à supprimer.
     */
    public const array HEADERS_TO_REMOVE = [
        'X-Powered-By',
        'x-powered-by',
        'Server',
        'server',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS_TO_REMOVE as $header) {
            header_remove($header);

            $response->headers->remove(
                key: $header,
            );
        }

        return $response;
    }
}
