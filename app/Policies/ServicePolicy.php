<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Service;
use App\Models\User;

/**
 * Habilitations sur les services internes d'un client (legacy `clt_service.php`).
 *
 * Même granularité que ClientPolicy : la permission « manage clients » porte le
 * domaine entier. Pas de `delete` : le legacy ne supprimait jamais un service,
 * il le désactivait.
 */
class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, Service $service): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, Service $service): bool
    {
        return $user->can('manage clients');
    }
}
