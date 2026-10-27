<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\Imprimante;
use App\Models\User;
use App\Policies\Concerns\AccesPortailClient;

/**
 * Habilitations sur les imprimantes d'un client (legacy `clt_imprimante.php`).
 *
 * Policy bi-guard, même principe que PostePolicy :
 *
 *  - `User` (guard `web`, intervenant AXN) : permission « manage clients », même
 *    granularité que ClientPolicy — comportement inchangé depuis la Phase 4.
 *  - `Client` (guard `client`, portail self-service) : **lecture seule stricte**,
 *    sous la même règle d'accès que les postes (cf. AccesPortailClient). Le
 *    legacy verrouillait déjà tous les champs de `clt_imprimante.php` hors profil
 *    AXN, et réservait le bloc « Commentaires » au profil `ADM` — d'où le `false`
 *    systématique sur `create` et `update` pour un client, administrateur
 *    compris. Le champ `commentaires` n'est par ailleurs jamais transmis aux vues
 *    du portail.
 *
 * Pas de `delete` : le legacy ne supprimait jamais une imprimante, il la
 * désactivait — remplacé ici par l'archivage (soft delete), action AXN.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde par
 * défaut (`web`). Les contrôleurs du portail passent donc explicitement par
 * `Gate::forUser(Auth::guard('client')->user())`.
 */
class ImprimantePolicy
{
    use AccesPortailClient;

    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user);
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, Imprimante $imprimante): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user) && $imprimante->client_id === $user->id;
        }

        return $user->can('manage clients');
    }

    public function create(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }

    public function update(User|Client $user, Imprimante $imprimante): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }
}
