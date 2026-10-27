<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\ElementTelecom;
use App\Models\User;
use App\Policies\Concerns\AccesPortailClient;

/**
 * Habilitations sur les éléments télécom d'un client (legacy
 * `clt_element_telecom.php`).
 *
 * Policy bi-guard, strictement calquée sur ElementReseauPolicy : l'écran télécom
 * est la version simplifiée de l'écran réseau et applique les mêmes verrous
 * (`$LogProfil == "ADM"` pour l'édition, `$ReadOnly`/`$Disabled` pour les profils
 * client). Lecture seule stricte pour tout `Client`, administrateur compris.
 *
 * Pas de `delete` : le legacy ne supprimait jamais un élément télécom, il le
 * désactivait — remplacé ici par l'archivage (soft delete), action AXN.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde par
 * défaut (`web`). Les contrôleurs du portail passent donc explicitement par
 * `Gate::forUser(Auth::guard('client')->user())`.
 */
class ElementTelecomPolicy
{
    use AccesPortailClient;

    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user);
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, ElementTelecom $elementTelecom): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user) && $elementTelecom->client_id === $user->id;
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

    public function update(User|Client $user, ElementTelecom $elementTelecom): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }
}
