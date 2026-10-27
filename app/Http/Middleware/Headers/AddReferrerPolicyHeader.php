<?php

declare(strict_types=1);

namespace App\Http\Middleware\Headers;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ajoute l'en-tête HTTP "Referrer-Policy" à la réponse.
 *
 * Définit la quantité d'informations sur le référent (envoyées avec l'en-tête "Referer")
 * qui doivent être incluses dans les requêtes.
 *
 * A utiliser dans un groupe de middlewares ("web" par défaut) ou sur les routes.
 * Si utilisé sur les routes alors doit être retiré du groupe de middlewares.
 *
 * Exemple d'utilisation sur les routes : ...->middleware('headers.referrer-policy:strict-origin')
 *
 * Doc et valeurs possibles :
 * https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Referrer-Policy
 */
final class AddReferrerPolicyHeader
{
    /**
     * Valeur de l'en-tête Referrer-Policy par défaut
     */
    public const string REFERRER_POLICY_DEFAULT_VALUE = 'strict-origin-when-cross-origin';

    /**
     * Valeurs possibles
     */
    public const array REFERRER_POLICY_AVAILABLE_VALUES = [
        'no-referrer',
        'no-referrer-when-downgrade',
        'origin',
        'origin-when-cross-origin',
        'same-origin',
        'strict-origin',
        'strict-origin-when-cross-origin',
        'unsafe-url',
    ];

    public function handle(Request $request, Closure $next, ?string $referrerPolicy = null): Response
    {
        $response = $next($request);

        $response->headers->set(
            key: 'Referrer-Policy',
            values: $this->value($referrerPolicy),
        );

        return $response;
    }

    private function value(?string $referrerPolicy = null): string
    {
        if ($referrerPolicy !== null && \in_array($referrerPolicy, self::REFERRER_POLICY_AVAILABLE_VALUES, true)) {
            return $referrerPolicy;
        }

        return self::REFERRER_POLICY_DEFAULT_VALUE;
    }
}
