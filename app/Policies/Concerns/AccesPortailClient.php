<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\Client;

/**
 * Règle d'accès aux écrans de consultation du parc depuis le portail client
 * (postes et imprimantes, legacy `clt_poste_lst.php` / `clt_poste_frm.php` /
 * `clt_imprimante.php`).
 *
 * Traduction de la table `$permissions` du legacy, qui posait
 * `$permissions['clt_poste_lst'] = $permissions['clt_poste_frm'] = 3` : rôles 1 à
 * 3 autorisés, rôle 4 bloqué. Les rôles étaient dérivés à la connexion par
 * `Connexion_clt()` (`www/inc/connexion.php`) :
 *
 *  - client **non complexe** (`client_complexe = 0`) : toute connexion, simple
 *    (`app_login`) ou administrateur (`app_login_adm`), devient rôle 2 — donc
 *    toujours autorisée ;
 *  - client **complexe** (`client_complexe = 1`) : connexion administrateur →
 *    rôle 3 (autorisé), connexion simple → rôle 4 (bloqué).
 *
 * Il ne reste donc qu'un seul cas bloqué : l'utilisateur simple d'un client
 * complexe. C'est exactement ce qu'exprime `clientAccedeAuParc()`.
 *
 * `clt_imprimante.php` n'apparaissait dans aucune entrée de `$permissions`, ce
 * qui le rendait théoriquement réservé au niveau 1 (AXN seul) — alors que tout
 * son contenu est conçu pour un accès client (filtrage par client, champs en
 * lecture seule selon le profil, bloc « Commentaires AXN » réservé au profil
 * `ADM`). L'analyse métier qualifie ça d'oubli de configuration ; décision actée
 * le 2026-09-22 : l'oubli est corrigé, l'écran imprimante suit la même règle que
 * les postes.
 *
 * Le profil du compte connecté n'est pas porté par le modèle `Client` (qui
 * représente l'entreprise, pas le compte), mais par la session — posée par
 * App\Http\Requests\EspaceClient\LoginRequest selon le mot de passe utilisé.
 * Une policy ne reçoit pas la requête : elle lit donc la session, comme le font
 * déjà les actions `valider`/`refuser` du Lot 1 côté contrôleur.
 */
trait AccesPortailClient
{
    /**
     * Le compte client connecté peut-il consulter le parc de son entreprise ?
     */
    protected function clientAccedeAuParc(Client $client): bool
    {
        return $client->est_complexe !== true || $this->estAdministrateurClient();
    }

    /**
     * Profil du compte connecté : le garde `client` porte l'entreprise, la
     * session porte lequel de ses deux comptes a servi.
     */
    protected function estAdministrateurClient(): bool
    {
        return session('espace_client.est_administrateur') === true;
    }
}
