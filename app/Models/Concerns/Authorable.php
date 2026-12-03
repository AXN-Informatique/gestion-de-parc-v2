<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Axn\EloquentAuthorable\AuthorableTrait;
use Illuminate\Auth\SessionGuard;

/**
 * Remplissage automatique de `created_by` / `updated_by` (axn/laravel-eloquent-authorable),
 * avec résolution du garde d'authentification à chaque appel.
 *
 * Le package met en cache l'instance du garde dans une variable statique de méthode : celle-ci
 * survit à la reconstruction du conteneur applicatif (notamment entre deux tests), ce qui conduit
 * à écrire l'identifiant d'un utilisateur qui n'existe plus. Ce trait neutralise ce cache.
 */
trait Authorable
{
    use AuthorableTrait;

    protected function getAuthInstance(): ?SessionGuard
    {
        $guard = app('auth')->guard($this->getGuardName());

        return $guard instanceof SessionGuard ? $guard : null;
    }
}
