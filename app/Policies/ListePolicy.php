<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Liste;
use App\Models\User;
use App\Services\Parametres\RemplacementReferentielService;

/**
 * Habilitations sur les items des listes du référentiel « gestion de parc ».
 *
 * Le legacy n'a aucune granularité sur ce domaine : toutes les pages exigeaient
 * le rôle 1 (Super-Administrateur) et le profil « ADM » (RT-1, inc/permissions.php).
 * Décision D2 : la permission « manage parameters » du starter porte l'intégralité
 * du domaine ; aucun droit en lecture seule n'est inventé.
 *
 * La suppression porte en plus les gardes métier de RT-5, déléguées au service.
 */
class ListePolicy
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function view(User $user, Liste $liste): bool
    {
        return $user->can('manage parameters');
    }

    public function create(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function update(User $user, Liste $liste): bool
    {
        return $user->can('manage parameters');
    }

    /**
     * Suppression : inactif ET plus aucune référence démontrable (RT-5).
     */
    public function delete(User $user, Liste $liste): bool
    {
        return $user->can('manage parameters')
            && $this->remplacement->peutEtreSupprime($liste);
    }

    /**
     * Réaffectation en masse vers un autre élément : même garde « inactif » que la
     * suppression, mais autorisée précisément lorsque des références subsistent.
     */
    public function remplacer(User $user, Liste $liste): bool
    {
        return $user->can('manage parameters')
            && ! $liste->actif
            && $this->remplacement->tablesNonMigrees($liste) === [];
    }

    /**
     * Modification de la famille d'un item.
     *
     * Le legacy autorisait ce changement sans aucun contrôle (R00-2), alors que
     * déplacer un item référencé d'une famille à l'autre corrompt silencieusement
     * les références de l'inventaire (la base ne contraint pas le couple
     * famille/FK). Décision D9 : la famille n'est modifiable que si l'absence de
     * référence est démontrée.
     */
    public function modifierFamille(User $user, Liste $liste): bool
    {
        return $user->can('manage parameters')
            && $this->remplacement->tablesNonMigrees($liste) === []
            && $this->remplacement->nombreDeReferences($liste) === 0;
    }
}
