<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\ObjetCompteRendu;
use App\Models\Procedure;
use App\Models\Service;
use App\Models\Site;
use App\Models\Utilisateur;

/*
|--------------------------------------------------------------------------
| Listes et archives des domaines du client (admin)
|--------------------------------------------------------------------------
|
| Vérifie le gabarit commun (carte `.listing-card`, pied « Affichage de X à Y
| sur Z », nom tronqué avec son `title`) sur les domaines qui n'ont pas leur
| propre fichier de test de liste. Chaque ligne du jeu de données : route de
| la liste, route des archives (null si le domaine n'en a pas), fabrique d'un
| enregistrement témoin, libellé attendu dans le `title` du lien.
|
*/

$domaines = [
    'services' => [
        'admin.clients.services.list',
        'admin.clients.services.archives',
        fn (Client $client, bool $archive = false) => ($archive ? Service::factory()->trashed() : Service::factory())
            ->for($client)->create(['nom' => 'Service témoin']),
        'Service témoin',
    ],
    'sites' => [
        'admin.clients.sites.list',
        'admin.clients.sites.archives',
        fn (Client $client, bool $archive = false) => ($archive ? Site::factory()->trashed() : Site::factory())
            ->for($client)->create(['nom' => 'Site témoin']),
        'Site témoin',
    ],
    'utilisateurs' => [
        'admin.clients.utilisateurs.list',
        'admin.clients.utilisateurs.archives',
        fn (Client $client, bool $archive = false) => ($archive ? Utilisateur::factory()->trashed() : Utilisateur::factory())
            ->for($client)->create(['nom' => 'Utilisateur témoin']),
        'Utilisateur témoin',
    ],
    'éléments réseau' => [
        'admin.clients.elements-reseau.list',
        'admin.clients.elements-reseau.archives',
        fn (Client $client, bool $archive = false) => ($archive ? ElementReseau::factory()->trashed() : ElementReseau::factory())
            ->for($client)->create(['libelle' => 'Élément réseau témoin']),
        'Élément réseau témoin',
    ],
    'éléments télécom' => [
        'admin.clients.elements-telecom.list',
        'admin.clients.elements-telecom.archives',
        fn (Client $client, bool $archive = false) => ($archive ? ElementTelecom::factory()->trashed() : ElementTelecom::factory())
            ->for($client)->create(['libelle' => 'Élément télécom témoin']),
        'Élément télécom témoin',
    ],
    'objets du compte rendu' => [
        'admin.clients.objets-compte-rendu.list',
        'admin.clients.objets-compte-rendu.archives',
        fn (Client $client, bool $archive = false) => ($archive ? ObjetCompteRendu::factory()->trashed() : ObjetCompteRendu::factory())
            ->for($client)->create(['libelle' => 'Objet témoin']),
        'Objet témoin',
    ],
    'procédures' => [
        'admin.clients.procedures.list',
        null,
        fn (Client $client) => Procedure::factory()->for($client)->create(['titre' => 'Procédure témoin']),
        'Procédure témoin',
    ],
    'contrats de maintenance' => [
        'admin.clients.contrats-maintenance.list',
        null,
        fn (Client $client) => ContratMaintenance::factory()->for($client)->create(['numero_contrat' => 'CM-TEMOIN-1']),
        'CM-TEMOIN-1',
    ],
];

$domainesAvecArchives = array_filter($domaines, fn (array $domaine): bool => $domaine[1] !== null);

it('affiche la liste d’un domaine client dans la carte commune avec son pied', function (string $routeListe, ?string $routeArchives, Closure $creer, string $libelle): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $creer($client);

    $this->get(route($routeListe, $client))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="'.$libelle.'"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
})->with($domaines);

it('affiche les archives d’un domaine client dans la carte commune avec son pied', function (string $routeListe, string $routeArchives, Closure $creer, string $libelle): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $creer($client, true);

    $this->get(route($routeArchives, $client))
        ->assertSuccessful()
        ->assertSee('class="card listing-card"', false)
        ->assertSee('title="'.$libelle.'"', false)
        ->assertSee('Affichage de 1 à 1 sur 1');
})->with($domainesAvecArchives);
