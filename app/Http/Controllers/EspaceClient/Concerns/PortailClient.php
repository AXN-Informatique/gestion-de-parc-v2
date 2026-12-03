<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient\Concerns;

use App\Models\Client;
use Illuminate\Support\Facades\Auth;

/**
 * Compte connecté au portail client.
 *
 * Le garde `client` porte l'entreprise ; la session porte lequel de ses deux comptes
 * (simple ou administrateur) a servi, posée par App\Http\Requests\EspaceClient\LoginRequest.
 * Les habilitations passent par `Gate::forUser($this->clientConnecte())` : explicite, elles ne
 * dépendent pas du garde par défaut (que `auth:client` bascule pourtant déjà sur `client`).
 */
trait PortailClient
{
    /**
     * Client authentifié sur le garde `client`. `axn-auth-client` garantit sa présence ;
     * `abort_unless` n'est qu'un garde-fou de typage.
     */
    protected function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }

    protected function estAdministrateurClient(): bool
    {
        return session('espace_client.est_administrateur') === true;
    }
}
