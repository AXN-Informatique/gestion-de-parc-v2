<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/*
|--------------------------------------------------------------------------
| Portail client — éléments réseau et télécom en consultation (Lot 3)
|--------------------------------------------------------------------------
|
| Couvre les règles métier du lot, reprises du legacy
| (`clt_element_reseau.php` / `clt_element_telecom.php`) :
|
|  1. **Règle d'accès à l'écran**, identique à celle des postes et imprimantes
|     (trait App\Policies\Concerns\AccesPortailClient) : seul l'utilisateur simple
|     d'un client « complexe » est bloqué.
|  2. **Lecture seule intégrale**, administrateur client compris : contrairement
|     au poste, aucun champ n'est saisissable — aucune route d'écriture n'existe.
|  3. **Isolation multi-client** (`inc/restrictions.php`) : l'élément d'un autre
|     client répond 403.
|  4. **Caractéristiques chiffrées** (cast `encrypted`) : en clair sur la fiche,
|     masquées par défaut sur la liste et révélées par `?caracteristiques=visible`
|     (legacy `?liste_masque`).
|
| Les tests passent par le vrai cycle HTTP (middleware `axn-auth-client` +
| session), comme aux Lots 1 et 2.
|
*/

/**
 * Session d'un administrateur client : le garde porte l'entreprise, la session
 * porte lequel de ses deux comptes a servi (cf. LoginRequest).
 *
 * Helper distinct de celui de EspaceClientPostesEtImprimantesTest : Pest charge
 * les deux fichiers dans le même process, deux fonctions de même nom entreraient
 * en collision.
 */
function sessionAdministrateurClientReseau(): array
{
    return ['espace_client.est_administrateur' => true];
}

it('affiche la liste et la fiche des éléments réseau d’un client non complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $element = ElementReseau::factory()->for($client)->create([
        'libelle' => 'SWITCH-ETAGE-2',
        'adresse_ip' => '192.168.1.42',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.list'))
        ->assertSuccessful()
        ->assertSee('SWITCH-ETAGE-2');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.show', $element))
        ->assertSuccessful()
        ->assertSee('SWITCH-ETAGE-2')
        ->assertSee('192.168.1.42');
});

it('affiche la liste et la fiche des éléments télécom d’un client non complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $element = ElementTelecom::factory()->for($client)->create([
        'libelle' => 'LIGNE-ACCUEIL-01',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.list'))
        ->assertSuccessful()
        ->assertSee('LIGNE-ACCUEIL-01');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.show', $element))
        ->assertSuccessful()
        ->assertSee('LIGNE-ACCUEIL-01');
});

it('bloque l’utilisateur simple d’un client complexe sur les quatre écrans', function (): void {
    $client = Client::factory()->complexe()->create();
    $elementReseau = ElementReseau::factory()->for($client)->create();
    $elementTelecom = ElementTelecom::factory()->for($client)->create();

    // Aucune session `est_administrateur` : c'est le compte simple, rôle 4 du
    // legacy — seul profil écarté par AccesPortailClient.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.list'))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.show', $elementReseau))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.list'))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.show', $elementTelecom))
        ->assertForbidden();
});

it('autorise l’administrateur d’un client complexe sur les quatre écrans', function (): void {
    $client = Client::factory()->complexe()->create();
    $elementReseau = ElementReseau::factory()->for($client)->create();
    $elementTelecom = ElementTelecom::factory()->for($client)->create();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->get(route('espace-client.elements-reseau.list'))
        ->assertSuccessful();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->get(route('espace-client.elements-reseau.show', $elementReseau))
        ->assertSuccessful();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->get(route('espace-client.elements-telecom.list'))
        ->assertSuccessful();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->get(route('espace-client.elements-telecom.show', $elementTelecom))
        ->assertSuccessful();
});

it('refuse l’accès aux éléments réseau et télécom d’un autre client', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();
    $elementReseau = ElementReseau::factory()->for($autre)->create();
    $elementTelecom = ElementTelecom::factory()->for($autre)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.show', $elementReseau))
        ->assertForbidden();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.show', $elementTelecom))
        ->assertForbidden();
});

it('n’expose aucune route d’écriture sur les éléments réseau et télécom', function (): void {
    $client = Client::factory()->create();
    $elementReseau = ElementReseau::factory()->for($client)->create(['libelle' => 'ORIGINE-RESEAU']);
    $elementTelecom = ElementTelecom::factory()->for($client)->create(['libelle' => 'ORIGINE-TELECOM']);

    // Les seules routes de ces deux groupes sont en GET : un PUT ou un POST sur
    // la fiche répond 405, et aucune URL de type `.../modifier` n'existe (404).
    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->put(route('espace-client.elements-reseau.show', $elementReseau), ['libelle' => 'PIRATE'])
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->put(route('espace-client.elements-telecom.show', $elementTelecom), ['libelle' => 'PIRATE'])
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->post('/espace-client/elements-reseau/'.$elementReseau->id.'/modifier', ['libelle' => 'PIRATE'])
        ->assertNotFound();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientReseau())
        ->post('/espace-client/elements-telecom/'.$elementTelecom->id.'/modifier', ['libelle' => 'PIRATE'])
        ->assertNotFound();

    expect($elementReseau->fresh()->libelle)->toBe('ORIGINE-RESEAU')
        ->and($elementTelecom->fresh()->libelle)->toBe('ORIGINE-TELECOM');

    // Et la policy elle-même refuse l'écriture, administrateur client compris.
    $this->withSession(sessionAdministrateurClientReseau());

    expect(Gate::forUser($client)->allows('update', $elementReseau))->toBeFalse()
        ->and(Gate::forUser($client)->allows('create', ElementReseau::class))->toBeFalse()
        ->and(Gate::forUser($client)->allows('update', $elementTelecom))->toBeFalse()
        ->and(Gate::forUser($client)->allows('create', ElementTelecom::class))->toBeFalse();
});

it('affiche les caractéristiques en clair sur la fiche d’un élément réseau', function (): void {
    $client = Client::factory()->create();
    $element = ElementReseau::factory()->for($client)->create([
        'caracteristiques' => 'VLAN 30 — 24 ports PoE',
    ]);

    // Stockage réellement chiffré : la valeur ne se lit pas en base telle quelle.
    expect(DB::table('elements_reseau')->where('id', $element->id)->value('caracteristiques'))
        ->not->toBe('VLAN 30 — 24 ports PoE');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.show', $element))
        ->assertSuccessful()
        ->assertSee('VLAN 30 — 24 ports PoE', false);
});

it('masque les caractéristiques dans la liste tant que la bascule n’est pas activée', function (): void {
    $client = Client::factory()->create();
    ElementReseau::factory()->for($client)->create([
        'libelle' => 'FIREWALL-DMZ',
        'caracteristiques' => 'Règle NAT sortante 8443',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.list'))
        ->assertSuccessful()
        ->assertSee('FIREWALL-DMZ')
        ->assertDontSee('Règle NAT sortante 8443', false)
        ->assertSee('***************');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.list', ['caracteristiques' => 'visible']))
        ->assertSuccessful()
        ->assertSee('Règle NAT sortante 8443', false);
});

it('affiche les demandes d’intervention liées à un élément réseau', function (): void {
    $client = Client::factory()->create();
    $element = ElementReseau::factory()->for($client)->create();

    DemandeIntervention::factory()->for($client)->create([
        'elementable_type' => ElementReseau::class,
        'elementable_id' => $element->id,
        'titre' => 'Switch qui redémarre seul',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-reseau.show', $element))
        ->assertSuccessful()
        ->assertSee('Switch qui redémarre seul', false);
});

it('affiche les demandes d’intervention liées à un élément télécom', function (): void {
    // Écart assumé du Lot 3 : le formulaire legacy ne proposait pas ce bloc sur
    // l'écran télécom, alors que la relation polymorphique existe bien côté
    // modèle et que le formulaire de demande du portail propose déjà ces
    // éléments.
    $client = Client::factory()->create();
    $element = ElementTelecom::factory()->for($client)->create();

    DemandeIntervention::factory()->for($client)->create([
        'elementable_type' => ElementTelecom::class,
        'elementable_id' => $element->id,
        'titre' => 'Ligne standard muette',
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.show', $element))
        ->assertSuccessful()
        ->assertSee('Ligne standard muette', false);
});

it('ne plante pas sur un élément télécom, qui n’a ni caractéristiques ni adresse IP', function (): void {
    $client = Client::factory()->create();
    $element = ElementTelecom::factory()->for($client)->create(['libelle' => 'SIP-TRUNK']);

    // Ces deux colonnes n'existent pas sur `elements_telecom` : aucune vue du
    // groupe ne doit y accéder.
    expect($element->getAttributes())->not->toHaveKey('caracteristiques')
        ->and($element->getAttributes())->not->toHaveKey('adresse_ip');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.list'))
        ->assertSuccessful()
        ->assertDontSee('Caractéristiques')
        ->assertDontSee('Adresse IP');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.elements-telecom.show', $element))
        ->assertSuccessful()
        ->assertSee('SIP-TRUNK')
        ->assertDontSee('Caractéristiques')
        ->assertDontSee('Adresse IP');
});

it('pré-sélectionne un élément réseau sur la création de demande lancée depuis sa fiche', function (): void {
    $client = Client::factory()->create();
    $element = ElementReseau::factory()->for($client)->create(['libelle' => 'ROUTEUR-PRESELECTION']);

    $reponse = $this->actingAs($client, 'client')
        ->get(route('espace-client.demandes-interventions.create', [
            'elementable_type' => ElementReseau::class,
            'elementable_id' => $element->id,
        ]))
        ->assertSuccessful();

    $reponse->assertSee('value="'.e(ElementReseau::class).'" selected', false);

    expect((string) $reponse->getContent())
        ->toMatch('/value="'.$element->id.'"\s+selected/');
});
