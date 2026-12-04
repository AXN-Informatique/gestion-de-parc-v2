<?php

declare(strict_types=1);

use App\Exports\PostesTransversalExport;
use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\ContratMaintenance;
use App\Models\Imprimante;
use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\Poste;
use App\Models\Processeur;
use App\Models\Service;
use App\Models\SystemeExploitation;
use App\Models\TypePoste;
use App\Models\Utilisateur;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/*
|--------------------------------------------------------------------------
| Écrans transverses du parc de postes
|--------------------------------------------------------------------------
|
| Couvre les deux fonctionnalités du legacy gestion-de-parc qui raisonnent sur
| tous les clients à la fois :
|  - `export_postes_csv.php` → App\Exports\PostesTransversalExport
|  - `recherche.php`         → App\Http\Listings\Admin\PostesTransversalListing
|
| Les deux sont réservés aux intervenants AXN (permission « manage clients »),
| comme le reste du domaine « clients ».
|
*/

/**
 * Lignes de l'export, déjà mises en forme, dans l'ordre de tri de l'export.
 *
 * @return array<int, array<array-key, mixed>>
 */
function lignesExportPostes(?CarbonImmutable $aujourdhui = null): array
{
    $export = new PostesTransversalExport($aujourdhui);

    $lignes = [];

    foreach ($export->query()->get() as $poste) {
        $lignes[] = $export->map($poste);
    }

    return $lignes;
}

/**
 * Lignes de l'export indexées par nom de poste.
 *
 * @return array<string, array<array-key, mixed>>
 */
function lignesExportPostesParNom(?CarbonImmutable $aujourdhui = null): array
{
    $lignes = [];

    foreach (lignesExportPostes($aujourdhui) as $ligne) {
        // Colonne 14 = « Nom du poste ».
        $lignes[(string) $ligne[14]] = $ligne;
    }

    return $lignes;
}

/**
 * Système d'exploitation du référentiel, par libellé exact.
 */
function osReferentiel(string $libelle): SystemeExploitation
{
    return SystemeExploitation::factory()->create(['libelle' => $libelle]);
}

/*
|--------------------------------------------------------------------------
| Export global du parc de postes
|--------------------------------------------------------------------------
*/

it('génère le fichier d’export du parc de postes', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    Poste::factory()->create();

    $response = $this->get(route('admin.clients.export-postes-transversal'));

    $response->assertOk();
    $response->assertDownload('postes-tous-clients.xlsx');

    expect($response->baseResponse->getFile()->getSize())->toBeGreaterThan(0);
});

it('refuse l’export du parc de postes sans la permission', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.clients.export-postes-transversal'))->assertForbidden();
});

it('exporte les postes de plusieurs clients à la fois', function (): void {
    $premier = Client::factory()->create(['raison_sociale' => 'AAA Première']);
    $second = Client::factory()->create(['raison_sociale' => 'BBB Seconde']);

    Poste::factory()->create(['client_id' => $premier->id, 'nom' => 'PC-AAA']);
    Poste::factory()->create(['client_id' => $second->id, 'nom' => 'PC-BBB']);

    $lignes = lignesExportPostes();

    // Colonne 8 = « Client » : les deux clients sont présents, triés par raison
    // sociale comme le legacy.
    expect(array_column($lignes, 8))->toBe(['AAA Première', 'BBB Seconde']);
});

it('sort les postes archivés en INACTIF, après les postes actifs du même client', function (): void {
    $client = Client::factory()->create(['raison_sociale' => 'Client unique']);

    // Le poste archivé est le plus ancien : sans le tri « actifs d'abord », il
    // sortirait en tête puisque le tri secondaire est la date d'achat.
    $archive = Poste::factory()->create([
        'client_id' => $client->id,
        'nom' => 'PC-ARCHIVE',
        'date_achat' => '2015-01-01',
    ]);
    $archive->delete();

    Poste::factory()->create([
        'client_id' => $client->id,
        'nom' => 'PC-ACTIF',
        'date_achat' => '2024-01-01',
    ]);

    $lignes = lignesExportPostes();

    expect(array_column($lignes, 14))->toBe(['PC-ACTIF', 'PC-ARCHIVE']);

    // Colonne 2 = « Poste actif ».
    expect($lignes[0][2])->toBe('ACTIF')
        ->and($lignes[1][2])->toBe('INACTIF');
});

it('marque le client archivé en CLIENT INACTIF', function (): void {
    $actif = Client::factory()->create(['raison_sociale' => 'AAA Actif']);
    $archive = Client::factory()->create(['raison_sociale' => 'BBB Archivé']);

    Poste::factory()->create(['client_id' => $actif->id, 'nom' => 'PC-ACTIF']);
    Poste::factory()->create(['client_id' => $archive->id, 'nom' => 'PC-ARCHIVE']);

    $archive->delete();

    $lignes = lignesExportPostesParNom();

    // Colonne 3 = « Client actif ». Le poste d'un client archivé reste exporté :
    // c'est le client qui est déprécié, pas son parc.
    expect($lignes['PC-ACTIF'][3])->toBe('CLIENT ACTIF')
        ->and($lignes['PC-ARCHIVE'][3])->toBe('CLIENT INACTIF')
        ->and($lignes['PC-ARCHIVE'][8])->toBe('BBB Archivé');
});

it('calcule l’ancienneté du poste et la formate avec une virgule', function (): void {
    Poste::factory()->create([
        'nom' => 'PC-AGE',
        'date_achat' => '2024-01-01',
    ]);

    Poste::factory()->create([
        'nom' => 'PC-SANS-DATE',
        'date_achat' => null,
    ]);

    // 2024-01-01 → 2025-12-31 = 730 jours (2024 est bissextile).
    $lignes = lignesExportPostesParNom(CarbonImmutable::parse('2025-12-31'));

    // Colonnes 16/17/18 = ancienneté en jours / mois / années.
    expect($lignes['PC-AGE'][16])->toBe(730)
        ->and($lignes['PC-AGE'][17])->toBe(24.0)
        ->and($lignes['PC-AGE'][18])->toBe(2.0);

    // Sans date d'achat : cellules vides, surtout pas 0 (une fiche incomplète
    // n'est pas un poste neuf).
    expect($lignes['PC-SANS-DATE'][16])->toBeNull()
        ->and($lignes['PC-SANS-DATE'][17])->toBeNull()
        ->and($lignes['PC-SANS-DATE'][18])->toBeNull();
});

it('affiche les trois cas de compatibilité Windows 11', function (): void {
    $compatible = Processeur::factory()->compatibleWindows11()->create();
    $incompatible = Processeur::factory()->create(['compatible_windows_11' => false]);

    Poste::factory()->create(['nom' => 'PC-OK', 'processeur_id' => $compatible->id]);
    Poste::factory()->create(['nom' => 'PC-KO', 'processeur_id' => $incompatible->id]);
    Poste::factory()->create(['nom' => 'PC-INCONNU', 'processeur_id' => null]);

    $lignes = lignesExportPostesParNom();

    // Colonne 28 = « Processeur : OK pour W11 ».
    expect($lignes['PC-OK'][28])->toBe('COMPATIBLE W11')
        ->and($lignes['PC-KO'][28])->toBe('NON COMPATIBLE W11')
        ->and($lignes['PC-INCONNU'][28])->toBeNull();
});

it('concatène les contrats de maintenance en cours du client', function (): void {
    $aujourdhui = CarbonImmutable::parse('2026-06-15');

    $client = Client::factory()->create(['raison_sociale' => 'Client à deux contrats']);

    ContratMaintenance::factory()->create([
        'client_id' => $client->id,
        'numero_contrat' => 'CM-B',
        'intitule' => 'Sauvegarde',
        'date_debut' => '2026-03-01',
        'date_fin' => '2027-02-28',
    ]);

    ContratMaintenance::factory()->create([
        'client_id' => $client->id,
        'numero_contrat' => 'CM-A',
        'intitule' => 'Maintenance postes',
        'date_debut' => '2025-01-01',
        'date_fin' => '2026-12-31',
    ]);

    // Contrat terminé avant la date d'observation : hors « en cours ».
    ContratMaintenance::factory()->create([
        'client_id' => $client->id,
        'numero_contrat' => 'CM-FINI',
        'intitule' => 'Ancien contrat',
        'date_debut' => '2020-01-01',
        'date_fin' => '2021-12-31',
    ]);

    // Contrat pas encore démarré.
    ContratMaintenance::factory()->create([
        'client_id' => $client->id,
        'numero_contrat' => 'CM-FUTUR',
        'intitule' => 'Contrat à venir',
        'date_debut' => '2027-01-01',
        'date_fin' => '2028-01-01',
    ]);

    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-CM']);

    $ligne = lignesExportPostesParNom($aujourdhui)['PC-CM'];

    // Colonnes 4 à 7 : numéros, intitulés, date de début la plus ancienne, date
    // de fin la plus lointaine — concaténation ordonnée par date de début, comme
    // le GROUP_CONCAT de la vue legacy `v90_client_contrats_en_cours`.
    expect($ligne[4])->toBe('CM-A | CM-B')
        ->and($ligne[5])->toBe('Maintenance postes | Sauvegarde')
        ->and($ligne[6])->toBe(Date::stringToExcel('2025-01-01'))
        ->and($ligne[7])->toBe(Date::stringToExcel('2027-02-28'));
});

it('laisse les colonnes de contrat vides pour un client sans contrat en cours', function (): void {
    Poste::factory()->create(['nom' => 'PC-SANS-CM']);

    $ligne = lignesExportPostesParNom()['PC-SANS-CM'];

    expect($ligne[4])->toBeNull()
        ->and($ligne[5])->toBeNull()
        ->and($ligne[6])->toBeNull()
        ->and($ligne[7])->toBeNull();
});

it('ne casse pas sur une raison sociale commençant par « = » (export du parc)', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => '== ARRETE == Société X']);

    Poste::factory()->create([
        'client_id' => $client->id,
        'nom' => '=SOMME(A1:A2)',
    ]);

    $response = $this->get(route('admin.clients.export-postes-transversal'));

    $response->assertOk();

    expect($response->baseResponse->getFile()->getSize())->toBeGreaterThan(0);
});

/*
|--------------------------------------------------------------------------
| Recherche transversale de postes
|--------------------------------------------------------------------------
*/

it('refuse l’écran de recherche transversale sans la permission', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.clients.recherche-postes'))->assertForbidden();
});

it('liste sans filtre les postes de plusieurs clients', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $premier = Client::factory()->create(['raison_sociale' => 'AAA Première']);
    $second = Client::factory()->create(['raison_sociale' => 'BBB Seconde']);

    Poste::factory()->create(['client_id' => $premier->id, 'nom' => 'PC-AAA']);
    Poste::factory()->create(['client_id' => $second->id, 'nom' => 'PC-BBB']);

    $this->get(route('admin.clients.recherche-postes'))
        ->assertOk()
        ->assertSee('PC-AAA')
        ->assertSee('PC-BBB')
        ->assertSee('AAA Première')
        ->assertSee('BBB Seconde');
});

it('renvoie vers la fiche du poste sous son client', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $poste = Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-LIEN']);

    $this->get(route('admin.clients.recherche-postes'))
        ->assertOk()
        ->assertSee(route('admin.clients.postes.edit', [$client, $poste]), false);
});

it('affiche les postes actifs avant les postes archivés', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    // Le poste archivé appartient au client dont la raison sociale passe en
    // premier : seul le tri « actifs d'abord » peut l'envoyer en fin de liste.
    $premier = Client::factory()->create(['raison_sociale' => 'AAA Première']);
    $second = Client::factory()->create(['raison_sociale' => 'BBB Seconde']);

    $archive = Poste::factory()->create(['client_id' => $premier->id, 'nom' => 'PC-ARCHIVE']);
    $archive->delete();

    Poste::factory()->create(['client_id' => $second->id, 'nom' => 'PC-ACTIF']);

    $this->get(route('admin.clients.recherche-postes'))
        ->assertOk()
        ->assertSeeInOrder(['PC-ACTIF', 'PC-ARCHIVE']);
});

it('filtre les postes sur la case « postes actifs uniquement »', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $archive = Poste::factory()->create(['nom' => 'PC-ARCHIVE']);
    $archive->delete();

    Poste::factory()->create(['nom' => 'PC-ACTIF']);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['actif' => '1']]))
        ->assertOk()
        ->assertSee('PC-ACTIF')
        ->assertDontSee('PC-ARCHIVE');
});

it('filtre les postes sur l’utilisateur rattaché', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $utilisateur = Utilisateur::factory()->create(['client_id' => $client->id]);

    $avec = Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-AVEC']);
    $avec->utilisateurs()->attach($utilisateur);

    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-SANS']);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['utilisateur_id' => $utilisateur->id]]))
        ->assertOk()
        ->assertSee('PC-AVEC')
        ->assertDontSee('PC-SANS');
});

it('filtre les postes sur l’imprimante rattachée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $imprimante = Imprimante::factory()->create(['client_id' => $client->id]);

    $avec = Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-AVEC']);
    $avec->imprimantes()->attach($imprimante, ['est_locale' => false, 'actif' => true]);

    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-SANS']);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['imprimante_id' => $imprimante->id]]))
        ->assertOk()
        ->assertSee('PC-AVEC')
        ->assertDontSee('PC-SANS');
});

it('filtre les postes sur la licence logicielle installée', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $licence = ClientLogiciel::factory()->create(['client_id' => $client->id]);

    $avec = Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-AVEC']);
    $avec->logiciels()->attach($licence);

    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-SANS']);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['client_logiciel_id' => $licence->id]]))
        ->assertOk()
        ->assertSee('PC-AVEC')
        ->assertDontSee('PC-SANS');
});

it('filtre les postes sur le processeur', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $processeur = Processeur::factory()->create();

    Poste::factory()->create(['nom' => 'PC-AVEC', 'processeur_id' => $processeur->id]);
    Poste::factory()->create(['nom' => 'PC-SANS', 'processeur_id' => Processeur::factory()->create()->id]);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['processeur_id' => $processeur->id]]))
        ->assertOk()
        ->assertSee('PC-AVEC')
        ->assertDontSee('PC-SANS');
});

it('filtre les postes sur le service', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create();
    $service = Service::factory()->create(['client_id' => $client->id, 'nom' => 'Comptabilité']);
    $autre = Service::factory()->create(['client_id' => $client->id, 'nom' => 'Production']);

    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-AVEC', 'service_id' => $service->id]);
    Poste::factory()->create(['client_id' => $client->id, 'nom' => 'PC-SANS', 'service_id' => $autre->id]);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['service_id' => $service->id]]))
        ->assertOk()
        ->assertSee('PC-AVEC')
        ->assertDontSee('PC-SANS');
});

it('filtre les postes sur le système d’exploitation', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $os = osReferentiel('Windows 11 Pro');
    $autre = osReferentiel('Windows 10 Pro');

    Poste::factory()->create(['nom' => 'PC-AVEC', 'os_id' => $os->id]);
    Poste::factory()->create(['nom' => 'PC-SANS', 'os_id' => $autre->id]);

    $this->get(route('admin.clients.recherche-postes', ['s' => ['os_id' => $os->id]]))
        ->assertOk()
        ->assertSee('PC-AVEC')
        ->assertDontSee('PC-SANS');
});

it('ne propose que les systèmes d’exploitation réellement utilisés', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $utilise = osReferentiel('Windows 11 Pro');
    osReferentiel('OS jamais installé');

    Poste::factory()->create(['nom' => 'PC-OS', 'os_id' => $utilise->id]);

    $this->get(route('admin.clients.recherche-postes'))
        ->assertOk()
        ->assertSee('Windows 11 Pro')
        ->assertDontSee('OS jamais installé');
});

it('affiche la marque et le modèle du poste dans la colonne Modèle', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $marque = Marque::factory()->create(['libelle' => 'Dell']);
    $typePoste = TypePoste::factory()->create(['libelle' => 'Portable']);

    $modele = ModelePoste::factory()->create([
        'marque_id' => $marque->id,
        'type_poste_id' => $typePoste->id,
        'modele' => 'Latitude 5540',
    ]);

    Poste::factory()->create(['nom' => 'PC-MODELE', 'modele_poste_id' => $modele->id]);

    $this->get(route('admin.clients.recherche-postes'))
        ->assertOk()
        ->assertSee('Dell Latitude 5540')
        ->assertSee('Portable');
});
