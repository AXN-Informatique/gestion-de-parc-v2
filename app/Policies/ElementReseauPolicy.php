<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\ElementReseau;
use App\Models\User;
use App\Policies\Concerns\AccesPortailClient;

/**
 * Habilitations sur les éléments réseau d'un client (legacy
 * `clt_element_reseau.php`).
 *
 * Policy bi-guard, même principe que PostePolicy / ImprimantePolicy :
 *
 *  - `User` (guard `web`, intervenant AXN) : permission « manage clients », même
 *    granularité que ClientPolicy — comportement inchangé depuis la Phase 7.
 *  - `Client` (guard `client`, portail self-service) : **lecture seule stricte**,
 *    sous la même règle d'accès que les postes et les imprimantes (cf.
 *    AccesPortailClient). Contrairement au poste, dont le champ « Détails /
 *    Chronologie » restait saisissable par un administrateur client, le legacy
 *    verrouille ici **tous** les champs hors profil AXN (`$LogProfil == "ADM"`
 *    pour l'édition, `$ReadOnly`/`$Disabled` pour les profils client) — d'où le
 *    `false` systématique sur `create` et `update` pour un client,
 *    administrateur compris.
 *
 * Pas de `delete` : le legacy ne supprimait jamais un élément réseau, il le
 * désactivait — remplacé ici par l'archivage (soft delete), action AXN.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde par
 * défaut (`web`). Les contrôleurs du portail passent donc explicitement par
 * `Gate::forUser(Auth::guard('client')->user())`.
 */
class ElementReseauPolicy
{
    use AccesPortailClient;

    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user);
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, ElementReseau $elementReseau): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user) && $elementReseau->client_id === $user->id;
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

    public function update(User|Client $user, ElementReseau $elementReseau): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }
}
