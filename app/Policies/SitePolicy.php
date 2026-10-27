<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Site;
use App\Models\User;

/**
 * Habilitations sur les sites d'un client (legacy `clt_site_pop.php`).
 *
 * Même granularité que ClientPolicy : la permission « manage clients » porte le
 * domaine entier. Pas de `delete` : le legacy ne supprimait jamais un site, il
 * le désactivait.
 */
class SitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, Site $site): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, Site $site): bool
    {
        return $user->can('manage clients');
    }
}
