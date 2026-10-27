<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\Poste;
use App\Models\User;
use App\Policies\Concerns\AccesPortailClient;

/**
 * Habilitations sur les postes d'un client (legacy `clt_poste_lst.php`,
 * `clt_poste_frm.php`).
 *
 * Policy bi-guard, même principe que DemandeInterventionPolicy : Laravel lie une
 * policy à une classe de modèle, pas à un garde — les deux publics du domaine
 * sont donc traités ici plutôt que dans deux policies concurrentes.
 *
 *  - `User` (guard `web`, intervenant AXN) : permission « manage clients », même
 *    granularité que ClientPolicy — comportement inchangé depuis la Phase 3.
 *  - `Client` (guard `client`, portail self-service) : **consultation** du parc
 *    de sa propre entreprise, sous la règle d'accès du legacy (cf.
 *    AccesPortailClient : seul l'utilisateur simple d'un client « complexe » est
 *    bloqué), et **une seule modification possible**, le champ « Détails /
 *    Chronologie » (`notes`), réservée à l'administrateur client.
 *
 * Pas de `delete` : le legacy ne supprimait jamais un poste, il le désactivait
 * (`poste_actif`) — remplacé ici par l'archivage (soft delete), action AXN.
 *
 * `create` répond `false` pour un client : la création d'un poste (et sa copie,
 * `clt_copy_poste_frm.php`, explicitement niveau 1 dans le legacy) reste une
 * action AXN.
 *
 * L'association et la dissociation des composants (écrans, cartes, périphériques,
 * utilisateurs) relèvent de `update` : ce sont des modifications du poste, pas des
 * ressources autonomes. Elles n'ont **aucune route côté portail** — la fiche
 * client les affiche en lecture seule, comme le legacy, qui ne proposait l'icône
 * de modification qu'aux intervenants AXN.
 *
 * Attention côté appelant : `Gate::authorize()` résout l'utilisateur du garde par
 * défaut (`web`). Les contrôleurs du portail passent donc explicitement par
 * `Gate::forUser(Auth::guard('client')->user())`.
 */
class PostePolicy
{
    use AccesPortailClient;

    public function viewAny(User|Client $user): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user);
        }

        return $user->can('manage clients');
    }

    public function view(User|Client $user, Poste $poste): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user) && $this->appartientAuClient($user, $poste);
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

    /**
     * Côté portail, `update` ne couvre qu'un seul champ : « Détails /
     * Chronologie » (`notes`), le seul que `clt_poste_frm.php` laissait saisir à
     * un administrateur client. Le contrôle fin (« seul `notes` est modifiable »)
     * n'est volontairement pas ici mais dans
     * App\Http\Requests\EspaceClient\PosteNotesRequest, qui ne déclare aucune
     * autre règle : un champ non déclaré n'est jamais validé, donc jamais
     * enregistré, quoi qu'un POST forgé transporte. Même parti pris que le
     * DemandeInterventionRequest du Lot 1.
     *
     * La condition porte sur le profil du compte (administrateur client), pas sur
     * `est_complexe` : le legacy ouvrait la saisie dès `$Log_ClientADM != 0`,
     * qu'il y ait ou non un second compte chez ce client.
     */
    public function update(User|Client $user, Poste $poste): bool
    {
        if ($user instanceof Client) {
            return $this->clientAccedeAuParc($user)
                && $this->appartientAuClient($user, $poste)
                && $this->estAdministrateurClient();
        }

        return $user->can('manage clients');
    }

    /**
     * Isolation multi-client : un client ne voit que son propre parc
     * (legacy `inc/restrictions.php`, contrôle par `id_client_fk`).
     */
    private function appartientAuClient(Client $client, Poste $poste): bool
    {
        return $poste->client_id === $client->id;
    }
}
