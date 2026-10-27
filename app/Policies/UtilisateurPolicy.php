<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Utilisateur;

/**
 * Habilitations sur l'annuaire des utilisateurs d'un client
 * (legacy `clt_utilisateur.php`).
 *
 * Même granularité que ClientPolicy : la permission « manage clients » porte le
 * domaine entier. Pas de `delete` : le legacy ne supprimait jamais un
 * utilisateur d'annuaire, il le désactivait (`t02_actif`).
 */
class UtilisateurPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, Utilisateur $utilisateur): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, Utilisateur $utilisateur): bool
    {
        return $user->can('manage clients');
    }
}
