<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ModeleImprimante;
use App\Models\User;
use App\Services\Parametres\RemplacementReferentielService;

/**
 * Habilitations sur les modèles d’imprimantes du référentiel « gestion de parc ».
 *
 * Le legacy n'a aucune granularité sur ce domaine : toutes les pages exigeaient
 * le rôle 1 (Super-Administrateur) et le profil « ADM » (RT-1, inc/permissions.php).
 * Décision D2 : la permission « manage parameters » du starter porte l'intégralité
 * du domaine ; aucun droit en lecture seule n'est inventé.
 *
 * La suppression porte en plus les gardes métier de RT-5, déléguées au service.
 */
class ModeleImprimantePolicy
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function view(User $user, ModeleImprimante $modeleImprimante): bool
    {
        return $user->can('manage parameters');
    }

    public function create(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function update(User $user, ModeleImprimante $modeleImprimante): bool
    {
        return $user->can('manage parameters');
    }

    /**
     * Suppression : inactif ET plus aucune référence démontrable (RT-5).
     */
    public function delete(User $user, ModeleImprimante $modeleImprimante): bool
    {
        return $user->can('manage parameters')
            && $this->remplacement->peutEtreSupprime($modeleImprimante);
    }

    /**
     * Réaffectation en masse vers un autre élément : même garde « inactif » que la
     * suppression, mais autorisée précisément lorsque des références subsistent.
     */
    public function remplacer(User $user, ModeleImprimante $modeleImprimante): bool
    {
        return $user->can('manage parameters')
            && ! $modeleImprimante->actif
            && $this->remplacement->tablesNonMigrees($modeleImprimante) === [];
    }
}
