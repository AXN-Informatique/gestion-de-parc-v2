<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\Procedure;
use App\Models\User;

/**
 * Habilitations sur les procédures documentaires d'un client
 * (legacy `procedure.php`).
 *
 * Policy bi-guard, même parti pris que DemandeInterventionPolicy : Laravel lie
 * une policy à une classe de modèle, pas à un garde.
 *
 *  - `User` (garde `web`, intervenant AXN) : permission « manage clients », même
 *    granularité que ClientPolicy — comportement inchangé depuis la Phase 8.
 *  - `Client` (garde `client`, portail self-service) : **lecture seule**, sur ses
 *    propres procédures **et seulement celles marquées « visible client »**.
 *
 * **Accès à l'écran ouvert à tout compte client**, contrairement aux postes,
 * imprimantes et éléments réseau/télécom : le legacy déclare
 * `$permissions['procedure'] = 4`, le niveau le moins privilégié — l'utilisateur
 * simple d'un client « complexe » y a donc droit. Le trait
 * App\Policies\Concerns\AccesPortailClient (qui écarte précisément ce profil pour
 * les écrans de parc, déclarés au niveau 3) n'a pas à s'appliquer ici, et
 * `viewAny` répond `true` à tout `Client`.
 *
 * **Correction d'un bug de contrôle d'accès du legacy sur `view`.** Le domaine
 * portait deux règles contradictoires (cf. `doc/analyse-metier/10-procedures.md`) :
 *
 *  - `procedure.php`, pour une consultation directe par `id_procedure`, ne
 *    vérifiait que l'appartenance (`id_client_fk = $Log_id_client`), **pas**
 *    `visible_client` — un client connaissant ou devinant l'identifiant d'une
 *    procédure non publiée de son propre compte (document de travail interne
 *    AXN) pouvait l'ouvrir ; seule la liste filtrait sur `visible_client` ;
 *  - `procedure_fichier_telechargement.php` appliquait, lui, la règle complète :
 *    *(`visible_client = 1` ET client propriétaire) OU profil AXN*.
 *
 * C'est la seconde, la seule cohérente avec l'intention du flag, qui est retenue
 * ici pour **tous** les accès client — fiche comme téléchargement de fichier
 * joint. Le comportement laxiste du legacy n'est volontairement pas reproduit :
 * même démarche que la Phase 11 « Sécurité » du plan principal, où les écarts de
 * contrôle d'accès du legacy sont corrigés et documentés plutôt que transcrits.
 *
 * Pas de `delete` : aucun des 4 fichiers legacy du domaine (`procedure.php`,
 * `procedure_fichier_pop.php`, `procedure_fichier_telechargement.php`,
 * `procedure_print_pop.php`) ne supprime une procédure — seule la suppression
 * d'un fichier joint individuel existe (`mode=supprimer_fichier`), et elle est
 * portée par Admin\Clients\ProcedureFichiersController, qui repasse par `update`
 * sur la procédure parente. Ajouter une suppression de procédure serait un ajout
 * de fonctionnalité, pas une migration.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde par
 * défaut (`web`). Les contrôleurs du portail client passent donc explicitement
 * par `Gate::forUser(Auth::guard('client')->user())`.
 */
class ProcedurePolicy
{
    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return true;
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, Procedure $procedure): bool
    {
        if ($user instanceof Client) {
            return $procedure->client_id === $user->id
                && $procedure->visible_client === true;
        }

        return $user->can('manage clients');
    }

    /**
     * Création réservée à AXN : le legacy n'affichait le formulaire en écriture
     * que pour `$LogProfil == "ADM"`.
     */
    public function create(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }

    /**
     * Modification réservée à AXN, administrateur client compris — y compris la
     * gestion des fichiers joints, qui repasse par cette capacité.
     */
    public function update(User|Client $user, Procedure $procedure): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }
}
