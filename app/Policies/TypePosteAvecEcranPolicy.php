<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TypePosteAvecEcran;
use App\Models\User;

/**
 * Habilitations sur la liste blanche des types de postes exigeant un écran.
 *
 * Le legacy ne fournissait aucune interface (table alimentée en SQL manuel,
 * R-TPE-2) : c'est l'origine des anomalies de données constatées (ligne
 * « Notebook » supprimée hors changelog, types homonymes au comportement
 * divergent). Décision D26 : un écran d'administration est fourni en 2.0, sous la
 * même permission que le reste du domaine (D2).
 *
 * La table ne porte pas d'indicateur d'activité : le workflow RT-5 ne s'applique
 * pas — retirer un type de la liste blanche est une simple suppression de ligne,
 * qui ne casse aucune référence (c'est cette table qui référence `types_postes`).
 */
class TypePosteAvecEcranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function view(User $user, TypePosteAvecEcran $typePosteAvecEcran): bool
    {
        return $user->can('manage parameters');
    }

    public function create(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function delete(User $user, TypePosteAvecEcran $typePosteAvecEcran): bool
    {
        return $user->can('manage parameters');
    }
}
