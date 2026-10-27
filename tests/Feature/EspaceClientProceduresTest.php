<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Procedure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/*
|--------------------------------------------------------------------------
| Portail client — procédures documentaires (Lot 4)
|--------------------------------------------------------------------------
|
| Couvre les règles métier du lot, reprises du legacy (`procedure.php` /
| `procedure_fichier_telechargement.php`, cf. doc/analyse-metier/10-procedures.md) :
|
|  1. **Accès ouvert à tout compte client** : `$permissions['procedure'] = 4`,
|     le niveau le moins privilégié — contrairement aux écrans de parc (niveau 3),
|     l'utilisateur simple d'un client « complexe » n'est pas écarté. Les quatre
|     combinaisons complexe/non complexe × administrateur/simple sont testées.
|  2. **Filtre `visible_client` sur la liste** (legacy `$sql_visible`).
|  3. **Filtre `visible_client` aussi sur la fiche et le téléchargement** :
|     correction du bug de contrôle d'accès du legacy, qui ne vérifiait que
|     l'appartenance pour un accès direct par identifiant.
|  4. **Lecture seule intégrale** : aucune route d'écriture n'existe.
|
| Les tests passent par le vrai cycle HTTP (middleware `axn-auth-client` +
| session), comme aux Lots 1 à 3.
|
*/

/**
 * Session d'un administrateur client : le garde porte l'entreprise, la session
 * porte lequel de ses deux comptes a servi (cf. LoginRequest).
 *
 * Helper distinct de ceux des Lots 2 et 3 : Pest charge tous les fichiers dans le
 * même process, deux fonctions de même nom entreraient en collision.
 */
function sessionAdministrateurClientProcedures(): array
{
    return ['espace_client.est_administrateur' => true];
}

/**
 * Attache un fichier joint à une procédure, sur le disque simulé.
 */
function fichierJointProcedure(Procedure $procedure, string $nom, string $titre): Media
{
    return $procedure
        ->addMedia(UploadedFile::fake()->create($nom, 12, 'application/pdf'))
        ->withCustomProperties(['titre' => $titre, 'date_revision' => null])
        ->toMediaCollection(Procedure::COLLECTION_FICHIERS_JOINTS);
}

it('ouvre la liste et la fiche des procédures pour les quatre profils client', function (bool $estComplexe, bool $estAdministrateur): void {
    // Le legacy déclare `procedure` au niveau 4 : aucune des restrictions des
    // écrans de parc (niveau 3, trait AccesPortailClient) ne s'applique ici. Le
    // seul profil bloqué ailleurs — l'utilisateur simple d'un client complexe —
    // doit donc passer sur ce domaine.
    //
    // Jeu de données plutôt qu'une boucle : `withSession()` appelé après qu'une
    // requête a déjà été jouée dans le même test redémarre la session et fait
    // perdre l'utilisateur posé par `actingAs()` sur un garde de session (le
    // middleware `auth:client` renvoie alors un 302 vers la page de connexion).
    // Artefact du harnais de test — reproduit à l'identique sur les écrans du
    // Lot 3, code non modifié —, contourné en donnant une application neuve à
    // chaque combinaison.
    $client = Client::factory()->create(['est_complexe' => $estComplexe]);
    $procedure = Procedure::factory()->for($client)->visibleClient()->create([
        'titre' => 'PROCEDURE-TESTEE',
    ]);

    $session = $estAdministrateur ? sessionAdministrateurClientProcedures() : [];

    $this->actingAs($client, 'client')
        ->withSession($session)
        ->get(route('espace-client.procedures.list'))
        ->assertSuccessful()
        ->assertSee('PROCEDURE-TESTEE');

    $this->actingAs($client, 'client')
        ->withSession($session)
        ->get(route('espace-client.procedures.show', $procedure))
        ->assertSuccessful();
})->with([
    'client simple, compte utilisateur' => [false, false],
    'client simple, compte administrateur' => [false, true],
    'client complexe, compte utilisateur' => [true, false],
    'client complexe, compte administrateur' => [true, true],
]);

it('ne liste que les procédures visibles du client connecté', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();

    Procedure::factory()->for($client)->visibleClient()->create(['titre' => 'PROC-VISIBLE-MOI']);
    Procedure::factory()->for($client)->create(['titre' => 'PROC-INTERNE-MOI']);
    Procedure::factory()->for($autre)->visibleClient()->create(['titre' => 'PROC-VISIBLE-AUTRE']);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.list'))
        ->assertSuccessful()
        ->assertSee('PROC-VISIBLE-MOI')
        // Filtre `visible_client` du listing (legacy `$sql_visible`) : la
        // procédure interne du client connecté n'apparaît pas.
        ->assertDontSee('PROC-INTERNE-MOI')
        // Isolation multi-client, portée par la relation du client connecté.
        ->assertDontSee('PROC-VISIBLE-AUTRE');
});

it('refuse l’accès direct à une procédure non visible de son propre client', function (): void {
    // **Le test central de ce lot.** Le legacy ne vérifiait, pour un accès direct
    // par `id_procedure`, que `id_client_fk` — pas `visible_client` : un client
    // pouvait ouvrir par URL une procédure interne de son propre compte. Bug
    // corrigé ici (ProcedurePolicy::view), pas reproduit.
    $client = Client::factory()->create();
    $interne = Procedure::factory()->for($client)->create(['titre' => 'PROC-INTERNE']);

    expect($interne->client_id)->toBe($client->id)
        ->and($interne->visible_client)->toBeFalse();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.show', $interne))
        ->assertForbidden();

    // Y compris pour un administrateur client : la règle ne dépend pas du profil
    // du compte, mais du flag de publication.
    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientProcedures())
        ->get(route('espace-client.procedures.show', $interne))
        ->assertForbidden();
});

it('refuse l’accès à une procédure visible d’un autre client', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();
    $procedure = Procedure::factory()->for($autre)->visibleClient()->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.show', $procedure))
        ->assertForbidden();
});

it('affiche la description en clair sur la fiche d’une procédure visible', function (): void {
    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->visibleClient()->create([
        'titre' => 'Redémarrage du serveur de sauvegarde',
        'description' => 'Étape 1 : couper le service. Étape 2 : relancer.',
    ]);

    // Stockage réellement chiffré : la valeur ne se lit pas en base telle quelle.
    expect(DB::table('procedures')->where('id', $procedure->id)->value('description'))
        ->not->toBe('Étape 1 : couper le service. Étape 2 : relancer.');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.show', $procedure))
        ->assertSuccessful()
        ->assertSee('Redémarrage du serveur de sauvegarde')
        ->assertSee('Étape 1 : couper le service. Étape 2 : relancer.', false);
});

it('télécharge le fichier joint d’une procédure visible de son client', function (): void {
    // Disque simulé : le disque réel est partagé avec l'environnement de
    // développement (même racine `storage/app`), un test ne doit rien y écrire.
    Storage::fake('procedures-fichiers');

    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->visibleClient()->create();
    $media = fichierJointProcedure($procedure, 'mode-operatoire.pdf', 'Mode opératoire');

    $reponse = $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.fichiers.download', [$procedure, $media]))
        ->assertSuccessful();

    expect($reponse->streamedContent())->toBe(Storage::disk('procedures-fichiers')->get($media->id.'/mode-operatoire.pdf'));

    // Le titre du document apparaît bien sur la fiche, avec son lien.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.show', $procedure))
        ->assertSuccessful()
        ->assertSee('Mode opératoire')
        ->assertSee('mode-operatoire.pdf');
});

it('refuse le téléchargement d’un fichier d’une procédure non visible de son client', function (): void {
    Storage::fake('procedures-fichiers');

    $client = Client::factory()->create();
    $interne = Procedure::factory()->for($client)->create();
    $media = fichierJointProcedure($interne, 'interne.pdf', 'Document interne');

    // Même règle que la fiche : c'est déjà celle qu'appliquait, seul du domaine,
    // `procedure_fichier_telechargement.php`.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.fichiers.download', [$interne, $media]))
        ->assertForbidden();
});

it('refuse le téléchargement d’un fichier d’une procédure d’un autre client', function (): void {
    Storage::fake('procedures-fichiers');

    $client = Client::factory()->create();
    $autre = Client::factory()->create();
    $procedure = Procedure::factory()->for($autre)->visibleClient()->create();
    $media = fichierJointProcedure($procedure, 'autre.pdf', 'Document d’un autre');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.fichiers.download', [$procedure, $media]))
        ->assertForbidden();
});

it('renvoie 404 sur un media appartenant à une autre procédure', function (): void {
    Storage::fake('procedures-fichiers');

    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->visibleClient()->create();
    $autreProcedure = Procedure::factory()->for($client)->visibleClient()->create();
    $media = fichierJointProcedure($autreProcedure, 'ailleurs.pdf', 'Ailleurs');

    // Binding imbriqué : le media est résolu à travers la procédure
    // (scopeBindings), il n'existe donc pas dans ce contexte.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.procedures.fichiers.download', [$procedure, $media]))
        ->assertNotFound();
});

it('n’expose aucune route d’écriture sur les procédures', function (): void {
    Storage::fake('procedures-fichiers');

    $client = Client::factory()->create();
    $procedure = Procedure::factory()->for($client)->visibleClient()->create(['titre' => 'ORIGINE-PROCEDURE']);
    $media = fichierJointProcedure($procedure, 'joint.pdf', 'Joint');

    $administrateur = sessionAdministrateurClientProcedures();

    // Les seules routes du groupe sont en GET : un PUT/POST sur la fiche ou la
    // liste répond 405, et aucune URL d'écriture n'existe (404).
    $this->actingAs($client, 'client')->withSession($administrateur)
        ->put(route('espace-client.procedures.show', $procedure), ['titre' => 'PIRATE'])
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')->withSession($administrateur)
        ->post(route('espace-client.procedures.list'), ['titre' => 'PIRATE'])
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')->withSession($administrateur)
        ->get('/espace-client/procedures/ajouter')
        ->assertNotFound();

    $this->actingAs($client, 'client')->withSession($administrateur)
        ->post('/espace-client/procedures/'.$procedure->id.'/modifier', ['titre' => 'PIRATE'])
        ->assertNotFound();

    // Dépôt et suppression de fichier joint : rien côté portail.
    $this->actingAs($client, 'client')->withSession($administrateur)
        ->post('/espace-client/procedures/'.$procedure->id.'/fichiers', [
            'titre' => 'Pirate',
            'fichier' => UploadedFile::fake()->create('pirate.pdf', 12, 'application/pdf'),
        ])
        ->assertNotFound();

    $this->actingAs($client, 'client')->withSession($administrateur)
        ->delete('/espace-client/procedures/'.$procedure->id.'/fichiers/'.$media->id)
        ->assertNotFound();

    expect($procedure->fresh()->titre)->toBe('ORIGINE-PROCEDURE')
        ->and($procedure->fresh()->fichiersJoints())->toHaveCount(1);

    // Et la policy elle-même refuse l'écriture, administrateur client compris.
    $this->withSession($administrateur);

    expect(Gate::forUser($client)->allows('create', Procedure::class))->toBeFalse()
        ->and(Gate::forUser($client)->allows('update', $procedure))->toBeFalse();
});

it('affiche l’entrée « Procédures » dans la navigation, y compris pour un utilisateur simple d’un client complexe', function (): void {
    // Le même compte ne voit ni « Postes » ni « Éléments réseau » (niveau 3),
    // mais bien « Procédures » (niveau 4) : les deux règles cohabitent.
    $client = Client::factory()->complexe()->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.dashboard'))
        ->assertSuccessful()
        ->assertSee(route('espace-client.procedures.list'), false)
        ->assertDontSee(route('espace-client.postes.list'), false);
});
