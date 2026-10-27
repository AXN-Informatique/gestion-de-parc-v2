<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Imprimante;
use App\Models\Poste;
use App\Models\PosteProtocole;
use App\Models\Utilisateur;

/*
|--------------------------------------------------------------------------
| Portail client — postes et imprimantes en consultation (Lot 2)
|--------------------------------------------------------------------------
|
| Couvre les trois règles métier du lot, toutes reprises du legacy :
|
|  1. **Règle d'accès à l'écran** (`$permissions['clt_poste_lst'] = 3`, rôles
|     dérivés par `Connexion_clt()`) : seul l'utilisateur simple d'un client
|     « complexe » est bloqué. Un client non complexe passe quel que soit son
|     compte ; un administrateur de client complexe passe aussi.
|  2. **Édition limitée à `notes`** (« Détails / Chronologie »), sur les postes
|     seulement, et seulement pour un administrateur client. Tout autre champ
|     posté est ignoré : PosteNotesRequest ne le déclare pas.
|  3. **Isolation multi-client** (`inc/restrictions.php`) : le matériel d'un autre
|     client répond 403.
|
| Plus la restriction propre à l'export tableur, que le legacy n'affichait qu'aux
| administrateurs clients (`if ($Log_ClientADM != 0)`).
|
| Les tests passent par le vrai cycle HTTP (middleware `axn-auth-client` +
| session), Tinker ne le traversant pas correctement — même parti pris qu'au
| Lot 1.
|
*/

/**
 * Session d'un administrateur client : le garde porte l'entreprise, la session
 * porte lequel de ses deux comptes a servi (cf. LoginRequest).
 */
function sessionAdministrateurClient(): array
{
    return ['espace_client.est_administrateur' => true];
}

it('affiche la liste et la fiche des postes d’un client non complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $poste = Poste::factory()->for($client)->create(['nom' => 'PC-COMPTA-01']);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.list'))
        ->assertSuccessful()
        ->assertSee('PC-COMPTA-01');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.show', $poste))
        ->assertSuccessful()
        ->assertSee('PC-COMPTA-01');
});

it('affiche la fiche d’un poste avec tous ses composants et ses demandes', function (): void {
    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create();

    $utilisateur = Utilisateur::factory()->for($client)->create();
    $poste->utilisateurs()->attach($utilisateur);

    $imprimante = Imprimante::factory()->for($client)->create(['nom' => 'HP-ACCUEIL']);
    $poste->imprimantes()->attach($imprimante, ['est_locale' => true, 'actif' => true]);

    PosteProtocole::factory()->for($poste)->create(['nom_ordinateur' => 'POSTE-42']);

    DemandeIntervention::factory()->for($client)->create([
        'elementable_type' => Poste::class,
        'elementable_id' => $poste->id,
        'titre' => 'Écran noir au démarrage',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.show', $poste))
        ->assertSuccessful()
        ->assertSee($utilisateur->nomComplet())
        ->assertSee('HP-ACCUEIL')
        ->assertSee('POSTE-42')
        ->assertSee('Écran noir au démarrage', false);
});

it('affiche la liste et la fiche des imprimantes d’un client non complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $imprimante = Imprimante::factory()->for($client)->create(['nom' => 'HP-LASER-02']);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.imprimantes.list'))
        ->assertSuccessful()
        ->assertSee('HP-LASER-02');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.imprimantes.show', $imprimante))
        ->assertSuccessful()
        ->assertSee('HP-LASER-02');
});

it('n’expose jamais les commentaires AXN d’une imprimante', function (): void {
    $client = Client::factory()->create();
    $imprimante = Imprimante::factory()->for($client)->create([
        'commentaires' => 'Toner facturé hors contrat — ne pas communiquer',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.imprimantes.show', $imprimante))
        ->assertSuccessful()
        ->assertDontSee('ne pas communiquer');
});

it('bloque l’utilisateur simple d’un client complexe sur les postes et imprimantes', function (): void {
    $client = Client::factory()->complexe()->create();
    $poste = Poste::factory()->for($client)->create();
    $imprimante = Imprimante::factory()->for($client)->create();

    // Aucune session `est_administrateur` : c'est le compte simple, rôle 4 du
    // legacy, seul profil que `$permissions['clt_poste_lst'] = 3` écartait.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.list'))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.show', $poste))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.imprimantes.list'))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.imprimantes.show', $imprimante))
        ->assertForbidden();
});

it('autorise l’administrateur d’un client complexe', function (): void {
    $client = Client::factory()->complexe()->create();
    $poste = Poste::factory()->for($client)->create();
    $imprimante = Imprimante::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClient())
        ->get(route('espace-client.postes.show', $poste))
        ->assertSuccessful();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClient())
        ->get(route('espace-client.imprimantes.show', $imprimante))
        ->assertSuccessful();
});

it('refuse l’accès au matériel d’un autre client', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();
    $poste = Poste::factory()->for($autre)->create();
    $imprimante = Imprimante::factory()->for($autre)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.show', $poste))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.imprimantes.show', $imprimante))
        ->assertForbidden();
});

it('laisse l’administrateur client modifier les détails d’un poste', function (): void {
    $client = Client::factory()->complexe()->create();
    $poste = Poste::factory()->for($client)->create(['notes' => 'Ancien contenu']);

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClient())
        ->put(route('espace-client.postes.update', $poste), [
            'notes' => 'Disque remplacé le 22/09/2026.',
        ])
        ->assertRedirect(route('espace-client.postes.show', $poste));

    // Cast `encrypted` : Eloquent déchiffre à la lecture.
    expect($poste->fresh()->notes)->toBe('Disque remplacé le 22/09/2026.');
});

it('ignore tout champ autre que les détails sur un POST forgé', function (): void {
    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create([
        'nom' => 'PC-ORIGINE',
        'numero_serie' => 'SN-ORIGINE',
    ]);

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClient())
        ->put(route('espace-client.postes.update', $poste), [
            'notes' => 'Note légitime.',
            'nom' => 'PC-PIRATE',
            'numero_serie' => 'SN-PIRATE',
            'mot_de_passe_bios' => 'hacked',
            'client_id' => Client::factory()->create()->id,
        ])
        ->assertRedirect();

    $poste->refresh();

    expect($poste->notes)->toBe('Note légitime.')
        ->and($poste->nom)->toBe('PC-ORIGINE')
        ->and($poste->numero_serie)->toBe('SN-ORIGINE')
        ->and($poste->mot_de_passe_bios)->toBeNull()
        ->and($poste->client_id)->toBe($client->id);
});

it('refuse la modification des détails à un utilisateur simple', function (): void {
    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create(['notes' => 'Ancien contenu']);

    // Pas d'administrateur en session : la consultation reste ouverte (client non
    // complexe), mais pas l'écriture.
    $this->actingAs($client, 'client')
        ->put(route('espace-client.postes.update', $poste), ['notes' => 'Tentative'])
        ->assertForbidden();

    expect($poste->fresh()->notes)->toBe('Ancien contenu');
});

it('refuse toute écriture sur une imprimante, même à un administrateur client', function (): void {
    $client = Client::factory()->create();
    $imprimante = Imprimante::factory()->for($client)->create();

    // Aucune route d'écriture n'existe : la seule route de fiche est en GET.
    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClient())
        ->put(route('espace-client.imprimantes.show', $imprimante), ['nom' => 'Renommée'])
        ->assertMethodNotAllowed();
});

it('réserve l’export des postes à l’administrateur client', function (): void {
    $client = Client::factory()->create();
    Poste::factory()->for($client)->count(2)->create();

    // L'utilisateur simple d'abord : la session du test survit d'une requête à
    // l'autre, poser `est_administrateur` en premier vaudrait pour les deux
    // appels.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.postes.export'))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClient())
        ->get(route('espace-client.postes.export'))
        ->assertSuccessful();
});

it('pré-sélectionne le matériel sur la création de demande lancée depuis une fiche', function (): void {
    $client = Client::factory()->create();
    $poste = Poste::factory()->for($client)->create(['nom' => 'PC-PRESELECTION']);

    $reponse = $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.create', [
            'elementable_type' => Poste::class,
            'elementable_id' => $poste->id,
        ]))
        ->assertSuccessful();

    // Le select du type est positionné sur « Poste »…
    $reponse->assertSee('value="'.e(Poste::class).'" selected', false);

    // …et l'option du poste est cochée. L'attribut `selected` est posé sur la
    // ligne suivante de l'attribut `value` dans le partial de formulaire, d'où la
    // tolérance aux espaces plutôt qu'un assertSee littéral.
    expect((string) $reponse->getContent())
        ->toMatch('/value="'.$poste->id.'"\s+selected/');
});
