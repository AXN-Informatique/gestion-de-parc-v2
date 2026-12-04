<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\User;

/**
 * Habilitations sur les demandes d'intervention d'un client
 * (legacy `clt_tache.php`).
 *
 * Policy bi-guard : Laravel lie une policy à une classe de modèle, pas à un
 * garde. Les deux publics du domaine sont donc traités ici plutôt que dans deux
 * policies concurrentes qu'il aurait fallu arbitrer à chaque appel.
 *
 *  - `User` (guard `web`, intervenant AXN) : permission « manage clients »,
 *    même granularité que ClientPolicy — comportement inchangé depuis la
 *    Phase 7.
 *  - `Client` (guard `client`, portail self-service) : propriété de la demande.
 *    Le legacy ouvrait `clt_tache.php` au niveau 4 (Utilisateur-Client), tout
 *    profil client authentifié pouvant créer et modifier les demandes de sa
 *    propre entreprise ; `inc/restrictions.php` n'ajoutait qu'un contrôle
 *    d'appartenance par `id_client_fk`, exactement ce que reproduit
 *    `appartientAuClient()`.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde
 * par défaut (`web`). Les contrôleurs du portail client passent donc
 * explicitement par `Gate::forUser(Auth::guard('client')->user())`.
 *
 * Pas de `delete` : l'archivage (soft delete) et la restauration d'une demande
 * sont des actions AXN gardées par `update`, comme les autres entités du domaine
 * « Clients & annuaire ». Les fichiers joints individuels se suppriment aussi
 * via `update` (cf. DemandeInterventionFichiersController). Le client du portail
 * ne peut pas archiver : le contrôleur du portail n'expose pas cette action.
 *
 * Pas de `enable`/`disable` non plus : contrairement aux ressources des Phases 2
 * à 5, une demande n'a pas de statut actif/inactif, elle a un état.
 *
 * La validation / le refus par l'administrateur client ne sont PAS des capacités
 * de cette policy : ce sont deux actions dédiées, gardées par le contrôleur du
 * portail (profil administrateur en session + client « complexe »), car elles
 * dépendent d'un état de session que la policy ne reçoit pas.
 */
class DemandeInterventionPolicy
{
    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return true;
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, DemandeIntervention $demandeIntervention): bool
    {
        if ($user instanceof Client) {
            return $this->appartientAuClient($user, $demandeIntervention);
        }

        return $user->can('manage clients');
    }

    /**
     * Un client crée toujours pour lui-même : le rattachement est imposé par le
     * contrôleur, qui passe par la relation `demandesInterventions()` du client
     * connecté — il n'y a donc pas de cible à contrôler ici.
     */
    public function create(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return true;
        }

        return $user->can('manage clients');
    }

    public function update(User|Client $user, DemandeIntervention $demandeIntervention): bool
    {
        if ($user instanceof Client) {
            return $this->appartientAuClient($user, $demandeIntervention);
        }

        return $user->can('manage clients');
    }

    /**
     * Isolation multi-client : un client ne voit et ne modifie que ses propres
     * demandes (legacy `inc/restrictions.php`).
     */
    private function appartientAuClient(Client $client, DemandeIntervention $demandeIntervention): bool
    {
        return $demandeIntervention->client_id === $client->id;
    }
}
