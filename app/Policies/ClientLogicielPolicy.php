<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ClientLogiciel;
use App\Models\User;

/**
 * Habilitations sur les licences logicielles d'un client
 * (legacy `clt_logiciel.php`).
 *
 * Même granularité que ClientPolicy : la permission « manage clients » porte le
 * domaine entier. Malgré son nom, `clt_logiciel.php` n'a jamais été en
 * self-service côté client — il était réservé aux intervenants AXN connectés
 * « en tant que » un client, et le bloc « Commentaires AXN » n'était même pas
 * rendu pour un profil client.
 *
 * Pas de `delete` : la suppression passait côté legacy par une popup dédiée
 * (`clt_modif_logiciel_pop.php`, hors périmètre), aucun workflow de suppression
 * n'est repris ici — cohérent avec les Phases 2 à 4, où la dépréciation passe
 * par le statut actif/inactif.
 */
class ClientLogicielPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function view(User $user, ClientLogiciel $clientLogiciel): bool
    {
        return $user->can('manage clients');
    }

    public function create(User $user): bool
    {
        return $user->can('manage clients');
    }

    public function update(User $user, ClientLogiciel $clientLogiciel): bool
    {
        return $user->can('manage clients');
    }
}
