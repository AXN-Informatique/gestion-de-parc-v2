<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ObjetCompteRendu;
use App\Models\User;

/**
 * Habilitations sur le référentiel d'objets de compte-rendu d'un client
 * (legacy `clt_objets_compte_rendu.php`).
 *
 * Même granularité que ClientPolicy : la permission « manage clients » porte le
 * domaine entier, aucune permission nouvelle n'est créée pour cette phase.
 *
 * Pas de `delete` : le legacy ne propose que la création, la modification et le
 * statut actif/inactif sur cette table — exactement comme les services et les
 * sites de la Phase 2.
 */
class ObjetCompteRenduPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, ObjetCompteRendu $objetCompteRendu): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, ObjetCompteRendu $objetCompteRendu): bool
    {
        return $user->can('manage clients');
    }
}
