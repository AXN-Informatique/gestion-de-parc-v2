<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PosteProtocole;
use App\Models\User;

/**
 * Habilitations sur les configurations réseau d'un poste
 * (legacy `clt_poste_protocole_frm.php`).
 *
 * Même granularité que ClientPolicy : la permission « manage clients » porte le
 * domaine entier.
 *
 * Contrairement aux autres entités du domaine, `delete` existe : une
 * configuration réseau est une ligne de paramétrage à part entière, sans
 * indicateur d'activité, et le legacy n'offrait aucun moyen de la retirer une
 * fois créée — écart assumé, l'écran le permet désormais.
 */
class PosteProtocolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, PosteProtocole $posteProtocole): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, PosteProtocole $posteProtocole): bool
    {
        return $user->can('manage clients');
    }

    public function delete(User $user, PosteProtocole $posteProtocole): bool
    {
        return $user->can('manage clients');
    }
}
