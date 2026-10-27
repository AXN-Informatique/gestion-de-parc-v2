<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

/**
 * Habilitations sur les fiches clients.
 *
 * Le legacy n'avait aucune granularité sur ce domaine : `clt.php` était absente
 * du tableau `$permissions` (donc théoriquement réservée au Super-Administrateur)
 * et n'implémentait, en pratique, qu'une redirection si la session n'était pas
 * un profil AXN. La permission « manage clients » porte ici l'intégralité du
 * domaine ; aucun droit en lecture seule n'est inventé.
 *
 * Pas de `delete` : le legacy n'a jamais proposé de suppression de client, la
 * dépréciation se fait par le statut actif/inactif.
 */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, Client $client): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, Client $client): bool
    {
        return $user->can('manage clients');
    }
}
