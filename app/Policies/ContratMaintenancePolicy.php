<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\User;
use App\Policies\Concerns\AccesPortailClient;

/**
 * Habilitations sur les contrats de maintenance d'un client (legacy
 * `contrat_maintenance.php` côté AXN, `tache_lst.php` côté portail client).
 *
 * Policy bi-guard, même principe que PostePolicy / ElementReseauPolicy :
 *
 *  - `User` (guard `web`, intervenant AXN) : la permission « manage clients »
 *    porte le domaine entier, même granularité que ClientPolicy. Côté legacy
 *    l'écran de gestion des contrats était même plus fermé que ça (route absente
 *    de `$permissions`, donc réservée au niveau 1, Super-Administrateur) ; aucune
 *    granularité supplémentaire n'est inventée ici — comportement inchangé.
 *  - `Client` (guard `client`, portail self-service) : **lecture seule stricte**,
 *    sous la même règle d'accès que les postes, imprimantes et éléments
 *    réseau/télécom (cf. AccesPortailClient). `$permissions['tache_lst'] = 3`
 *    dans le legacy : seul l'utilisateur simple d'un client « complexe » est
 *    écarté.
 *
 * **Aucune écriture côté client, administrateur-client compris.**
 * `www/tache_lst.php` pose `$disabled = 'disabled'` dès que le compte connecté
 * est un compte client hors profil AXN (`$Log_id_client` non vide ET
 * `$LogProfil != "ADM"`), sans aucune exception de profil : les champs d'excédent
 * facturé, la case « excédent validé » et le commentaire d'excédent sont tous
 * verrouillés, et le bouton d'enregistrement n'est rendu que si
 * `$LogProfil == "ADM"`. D'où le `false` systématique sur `create` et `update`
 * pour un `Client`, et l'absence de toute route d'écriture côté portail.
 *
 * Pas de `delete` : le legacy ne supprime jamais un contrat. Pas non plus de
 * `enable`/`disable` : contrairement aux postes ou aux sites, un contrat n'a pas
 * d'indicateur actif/inactif — sa fin de vie passe par `etat_id` (référentiel
 * `etat_contrat_maintenance`) et par sa date de fin.
 *
 * L'association des sites couverts et la consultation de l'historique de solde
 * relèvent de `update` et de `view` : ce sont des facettes du contrat, pas des
 * ressources autonomes. Le recalcul du solde relève de `update` — il reste donc
 * hors d'atteinte d'un client, ce qui est voulu.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde par
 * défaut (`web`). Les contrôleurs du portail passent donc explicitement par
 * `Gate::forUser(Auth::guard('client')->user())`.
 */
class ContratMaintenancePolicy
{
    use AccesPortailClient;

    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user);
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, ContratMaintenance $contratMaintenance): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user) && $contratMaintenance->client_id === $user->id;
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

    public function update(User|Client $user, ContratMaintenance $contratMaintenance): bool
    {
        if ($user instanceof Client) {
            return false;
        }

        return $user->can('manage clients');
    }
}
