<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\Intervention;
use App\Models\User;

/**
 * Habilitations sur les comptes-rendus d'intervention (legacy `clt_tache.php`,
 * bloc « compte-rendu » du formulaire).
 *
 * Policy bi-guard, même principe que DemandeInterventionPolicy :
 *
 *  - `User` (guard `web`, intervenant AXN) : permission « manage clients »,
 *    comportement inchangé.
 *  - `Client` (guard `client`, portail self-service) : **lecture seule**. Le
 *    legacy réservait déjà la saisie d'un compte-rendu aux intervenants AXN
 *    (`$LogProfil == "ADM"`), et le modèle porte `commentaire_interne`, champ
 *    interne AXN qui ne doit jamais être exposé ni écrit côté client. `create`
 *    et `update` répondent donc toujours `false` pour un client, quelle que
 *    soit l'appartenance.
 *
 * La consultation, elle, suit la demande parente : un client voit les
 * comptes-rendus des demandes de sa propre entreprise, et eux seuls.
 *
 * Pas de `delete` (le legacy ne supprime jamais un compte-rendu) ni de
 * `enable`/`disable` (pas de notion d'actif sur cette entité) — mêmes raisons
 * que DemandeInterventionPolicy.
 */
class InterventionPolicy
{
    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return true;
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, Intervention $intervention): bool
    {
        if ($user instanceof Client) {
            return $this->appartientAuClient($user, $intervention);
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

    public function update(User|Client $user, Intervention $intervention): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }

    /**
     * Appartenance remontée par la demande parente : un compte-rendu n'a pas de
     * `client_id` propre, il hérite de celui de sa demande.
     */
    private function appartientAuClient(Client $client, Intervention $intervention): bool
    {
        return $intervention->demandeIntervention?->client_id === $client->id;
    }
}
