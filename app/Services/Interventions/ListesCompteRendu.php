<?php

declare(strict_types=1);

namespace App\Services\Interventions;

use App\Models\Client;
use App\Models\Intervention;

/**
 * Listes de saisie d'un compte-rendu, communes à App\Livewire\AjoutCompteRenduModal et à
 * l'écran de modification, filtrées sur le client (InterventionRequest::regles() revérifie).
 *
 * `$intervention` porte les valeurs sélectionnées : un site, objet ou licence archivé reste
 * proposé tant qu'il est la valeur courante (RT-4d).
 */
class ListesCompteRendu
{
    /**
     * Vocabulaire fermé du legacy pour le sujet principal.
     *
     * @var array<int, string>
     */
    public const array SUJETS = ['Matériel', 'Réseau', 'Logiciel', 'Utilisateur'];

    /**
     * @return array{sites: array<int, string>, objetsCompteRendu: array<int, string>, logiciels: array<int, string>, sujets: array<int, string>}
     */
    public function pour(Client $client, Intervention $intervention): array
    {
        return [
            // Un site archivé depuis reste proposé tant qu'il est la valeur
            // courante du compte-rendu (RT-4d), faute de quoi rouvrir une
            // intervention ancienne effacerait silencieusement son site.
            'sites' => $client->sites()->actifsOuCourant($intervention->site_id)->orderBy('nom')->pluck('nom', 'id')->all(),
            // Le legacy filtre cette liste sur `t19_actif = 1` et le client courant.
            'objetsCompteRendu' => $client->objetsCompteRendu()
                ->actifsOuCourant($intervention->objet_compte_rendu_id)
                ->orderBy('libelle')
                ->pluck('libelle', 'id')
                ->all(),
            'logiciels' => $client->logiciels()
                ->actifsOuCourant($intervention->client_logiciel_id)
                ->with('logiciel')
                ->get()
                ->pluck('logiciel.nom', 'id')
                ->filter()
                ->all(),
            'sujets' => self::SUJETS,
        ];
    }
}
