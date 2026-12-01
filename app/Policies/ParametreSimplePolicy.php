<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ParametreSimple;
use App\Models\User;
use App\Services\Parametres\RemplacementReferentielService;

/**
 * Habilitations sur les paramètres simples du référentiel « gestion de parc »
 * (marques, types de postes, états de tâche…).
 *
 * Le legacy n'a aucune granularité sur ce domaine : toutes les pages exigeaient
 * le rôle 1 (Super-Administrateur) et le profil « ADM » (RT-1, inc/permissions.php).
 * Décision D2 : la permission « manage parameters » du starter porte l'intégralité
 * du domaine ; aucun droit en lecture seule n'est inventé.
 *
 * Enregistrée pour la classe de base dans AppServiceProvider : la Gate la résout
 * pour chacune des sous-classes.
 */
class ParametreSimplePolicy
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function view(User $user, ParametreSimple $element): bool
    {
        return $user->can('manage parameters');
    }

    public function create(User $user): bool
    {
        return $user->can('manage parameters');
    }

    public function update(User $user, ParametreSimple $element): bool
    {
        return $user->can('manage parameters');
    }

    /**
     * Suppression : inactif ET plus aucune référence démontrable (RT-5).
     */
    public function delete(User $user, ParametreSimple $element): bool
    {
        return $user->can('manage parameters')
            && $this->remplacement->peutEtreSupprime($element);
    }

    /**
     * Réaffectation en masse vers un autre élément : même garde « inactif » que la
     * suppression, mais autorisée précisément lorsque des références subsistent.
     */
    public function remplacer(User $user, ParametreSimple $element): bool
    {
        return $user->can('manage parameters')
            && ! $element->actif
            && $this->remplacement->tablesNonMigrees($element) === [];
    }
}
