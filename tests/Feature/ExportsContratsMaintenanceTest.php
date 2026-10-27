<?php

declare(strict_types=1);

use App\Enums\FamilleListe;
use App\Exports\MensuelContratsMaintenanceExport;
use App\Exports\SituationContratsMaintenanceExport;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use App\Models\Liste;
use Carbon\CarbonImmutable;

/*
|--------------------------------------------------------------------------
| Exports des contrats de maintenance
|--------------------------------------------------------------------------
|
| Couvre les deux exports transverses repris du legacy gestion-de-parc :
| `suivi_cm_a_la_date_du_jour.php` (situation à la date du jour) et
| `suivi_cm_csv.php` (détail mensuel).
|
| Point de vigilance commun aux deux : le legacy recalculait et réécrivait tout
| l'historique de solde des contrats listés à chaque génération. Cet effet de
| bord est volontairement supprimé — d'où les assertions de comptage avant/après
| sur `historiques_solde_contrat_maintenance`.
|
*/

/**
 * Périodicité du référentiel, par libellé exact — c'est sur ce libellé que
 * repose la règle d'échéance de facturation, comme dans le legacy.
 */
function periodicite(string $libelle): Liste
{
    return Liste::factory()
        ->famille(FamilleListe::PeriodeContratMaintenance)
        ->create(['libelle' => $libelle]);
}

/**
 * Lignes de l'export de situation, déjà mises en forme, indexées par numéro de
 * contrat.
 *
 * @return array<string, array<array-key, mixed>>
 */
function lignesSituation(?CarbonImmutable $aujourdhui = null): array
{
    $export = new SituationContratsMaintenanceExport($aujourdhui);

    $lignes = [];

    foreach ($export->query()->get() as $contrat) {
        $ligne = $export->map($contrat);
        $lignes[(string) $ligne[0]] = $ligne;
    }

    return $lignes;
}

/**
 * Lignes de l'export mensuel, ligne de totaux exclue, indexées par numéro de
 * contrat.
 *
 * @return array<string, array<int, mixed>>
 */
function lignesMensuel(string $mois): array
{
    $export = new MensuelContratsMaintenanceExport(CarbonImmutable::parse($mois.'-01'));

    $lignes = [];

    foreach ($export->collection() as $ligne) {
        if ($ligne[0] === 'TOTAUX') {
            continue;
        }

        $lignes[(string) $ligne[0]] = $ligne;
    }

    return $lignes;
}

/**
 * Ligne de totaux de l'export mensuel.
 *
 * @return array<int, mixed>
 */
function totauxMensuel(string $mois): array
{
    $export = new MensuelContratsMaintenanceExport(CarbonImmutable::parse($mois.'-01'));

    return $export->collection()->last();
}

/*
|--------------------------------------------------------------------------
| Export « situation à la date du jour »
|--------------------------------------------------------------------------
*/

it('génère le fichier de situation des contrats de maintenance', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    ContratMaintenance::factory()->create();

    $response = $this->get(route('admin.clients.export-situation-contrats-maintenance'));

    $response->assertOk();
    $response->assertDownload('situation-contrats-maintenance.xlsx');

    expect($response->baseResponse->getFile()->getSize())->toBeGreaterThan(0);
});

it('refuse l’export de situation sans la permission', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.clients.export-situation-contrats-maintenance'))->assertForbidden();
});

it('exclut le contrat « hors CM » de l’export de situation', function (): void {
    $client = Client::factory()->create(['raison_sociale' => 'AXN Informatique']);

    ContratMaintenance::factory()->create([
        'id' => ContratMaintenance::ID_HORS_CM,
        'client_id' => $client->id,
        'numero_contrat' => 'CM100',
    ]);

    ContratMaintenance::factory()->create(['numero_contrat' => 'CM200']);

    expect(array_keys(lignesSituation()))->toBe(['CM200']);
});

it('met le quota, le montant et le statut d’un contrat terminé à zéro', function (): void {
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'FINI',
        'date_debut' => '2020-01-01',
        'date_fin' => '2022-12-31',
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 80,
    ]);

    ContratMaintenance::factory()->create([
        'numero_contrat' => 'ENCOURS',
        'date_debut' => '2020-01-01',
        'date_fin' => CarbonImmutable::today()->addYear()->toDateString(),
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 80,
    ]);

    $lignes = lignesSituation();

    // Quota (index 6), montant (7), statut (9).
    expect($lignes['FINI'][6])->toBe(0.0)
        ->and($lignes['FINI'][7])->toBe(0.0)
        ->and($lignes['FINI'][9])->toBe('Terminé');

    expect($lignes['ENCOURS'][6])->toBe(10.0)
        ->and($lignes['ENCOURS'][7])->toBe(800.0)
        ->and($lignes['ENCOURS'][9])->toBeNull();
});

it('laisse le solde vide quand le contrat n’a aucun historique', function (): void {
    ContratMaintenance::factory()->create(['numero_contrat' => 'SANS']);

    // Colonne « Solde actuel » (index 8) : vide, et surtout pas « 0h00 » — une
    // absence de calcul n'est pas un solde nul.
    expect(lignesSituation()['SANS'][8])->toBeNull();
});

it('retient la ligne d’historique la plus récente antérieure à ce jour', function (): void {
    $contrat = ContratMaintenance::factory()->create(['numero_contrat' => 'MULTI']);

    $moisCourant = CarbonImmutable::today()->startOfMonth();

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $contrat->id,
        'mois' => $moisCourant->subMonths(2)->toDateString(),
        'a_reporter_minutes' => 60,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $contrat->id,
        'mois' => $moisCourant->subMonth()->toDateString(),
        'a_reporter_minutes' => 750,
    ]);

    // Mois à venir : déjà calculé, mais postérieur à la date du jour.
    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $contrat->id,
        'mois' => $moisCourant->addMonths(2)->toDateString(),
        'a_reporter_minutes' => 9999,
    ]);

    expect(lignesSituation()['MULTI'][8])->toBe('12h30');
});

it('n’écrit rien en base à la génération de l’export de situation', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $contrat = ContratMaintenance::factory()->create();

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $contrat->id,
        'mois' => CarbonImmutable::today()->startOfMonth()->toDateString(),
        'a_reporter_minutes' => 120,
    ]);

    $avant = HistoriqueSoldeContratMaintenance::query()->get()->toArray();

    $this->get(route('admin.clients.export-situation-contrats-maintenance'))->assertOk();

    expect(HistoriqueSoldeContratMaintenance::query()->get()->toArray())->toBe($avant);
});

it('ne casse pas sur une raison sociale commençant par « = » (export de situation)', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => '== ARRETE == Société X']);

    ContratMaintenance::factory()->create([
        'client_id' => $client->id,
        'numero_contrat' => '=SOMME(A1:A2)',
    ]);

    $this->get(route('admin.clients.export-situation-contrats-maintenance'))->assertOk();
});

/*
|--------------------------------------------------------------------------
| Export mensuel détaillé
|--------------------------------------------------------------------------
*/

it('génère le fichier mensuel des contrats de maintenance', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    ContratMaintenance::factory()->create([
        'date_debut' => '2026-01-01',
        'date_fin' => '2027-01-01',
    ]);

    $response = $this->get(route('admin.clients.export-mensuel-contrats-maintenance.generer', ['mois' => '2026-06']));

    $response->assertOk();
    $response->assertDownload('contrats-maintenance-2026-06.xlsx');

    expect($response->baseResponse->getFile()->getSize())->toBeGreaterThan(0);
});

it('affiche l’écran de critères de l’export mensuel', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.clients.export-mensuel-contrats-maintenance'))
        ->assertOk()
        ->assertSee('name="mois"', false);
});

it('exige un mois valide sur l’export mensuel', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $this->get(route('admin.clients.export-mensuel-contrats-maintenance.generer'))
        ->assertSessionHasErrors('mois');

    $this->get(route('admin.clients.export-mensuel-contrats-maintenance.generer', ['mois' => '06/2026']))
        ->assertSessionHasErrors('mois');
});

it('écarte de l’export mensuel les contrats terminés avant le mois demandé', function (): void {
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'AVANT',
        'date_debut' => '2024-01-01',
        'date_fin' => '2026-05-31',
    ]);

    ContratMaintenance::factory()->create([
        'numero_contrat' => 'PENDANT',
        'date_debut' => '2024-01-01',
        'date_fin' => '2026-06-30',
    ]);

    expect(array_keys(lignesMensuel('2026-06')))->toBe(['PENDANT']);
});

it('garde le contrat « hors CM » dans l’export mensuel', function (): void {
    // Écart du legacy reproduit tel quel : `suivi_cm_csv.php` ne filtre que sur
    // la date de fin, contrairement à `suivi_cm_a_la_date_du_jour.php`.
    ContratMaintenance::factory()->create([
        'id' => ContratMaintenance::ID_HORS_CM,
        'numero_contrat' => 'CM100',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
    ]);

    expect(array_keys(lignesMensuel('2026-06')))->toBe(['CM100']);
});

it('reporte le solde initial d’un contrat démarrant au premier jour du mois de facturation', function (): void {
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'DEMARRE',
        // Mois demandé 2026-06 → éléments de facturation au 2026-07-01.
        'date_debut' => '2026-07-01',
        'date_fin' => '2029-07-01',
        'solde_initial_minutes' => 300,
    ]);

    // Colonne « À reporter » (index 10) : le solde de début de contrat, alors
    // même qu'aucune ligne d'historique n'existe pour ce mois.
    expect(lignesMensuel('2026-06')['DEMARRE'][10])->toBe('5h00');
});

it('neutralise les colonnes de facturation d’un contrat se terminant dans le mois demandé', function (): void {
    $contrat = ContratMaintenance::factory()->create([
        'numero_contrat' => 'SORTANT',
        'date_debut' => '2024-06-01',
        'date_fin' => '2026-06-30',
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 80,
        'periodicite_id' => periodicite('Mensuel')->id,
        'paiement_id' => Liste::factory()->famille(FamilleListe::TypeFacturation)->create(['libelle' => 'Virement'])->id,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $contrat->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => 3000,
    ]);

    $ligne = lignesMensuel('2026-06')['SORTANT'];

    expect($ligne[6])->toBe(0.0)      // Montant mensuel
        ->and($ligne[7])->toBeNull()  // Échéance de facturation
        ->and($ligne[8])->toBeNull()  // Périodicité
        ->and($ligne[9])->toBeNull()  // Mode de paiement
        ->and($ligne[14])->toBe(0.0)  // Quota mensuel en heures
        ->and($ligne[15])->toBe(0.0)  // À reporter en heures
        ->and($ligne[16])->toBe(0.0); // Surplus horaire, malgré un report élevé

    // La colonne « À reporter » lisible n'est pas neutralisée par le legacy.
    expect($ligne[10])->toBe('50h00');
});

it('détermine l’échéance de facturation selon la périodicité', function (): void {
    $mensuel = periodicite('Mensuel');
    $trimestriel = periodicite('Trimestriel');
    $annuel = periodicite('Annuel');

    // Mois demandé 2026-06 → mois de facturation 2026-07.
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'MENSUEL',
        'date_debut' => '2024-02-01',
        'date_fin' => '2030-01-01',
        'periodicite_id' => $mensuel->id,
    ]);

    // Écart 2024-02 → 2026-07 = 29 mois, multiple de aucun des pas.
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'TRI-NON',
        'date_debut' => '2024-02-01',
        'date_fin' => '2030-01-01',
        'periodicite_id' => $trimestriel->id,
    ]);

    // Écart 2024-01 → 2026-07 = 30 mois, multiple de 3.
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'TRI-OUI',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'periodicite_id' => $trimestriel->id,
    ]);

    // Écart 2024-07 → 2026-07 = 24 mois, multiple de 12.
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'ANNUEL-OUI',
        'date_debut' => '2024-07-01',
        'date_fin' => '2030-01-01',
        'periodicite_id' => $annuel->id,
    ]);

    // Sans périodicité renseignée : jamais d'échéance.
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'SANS-PERIODE',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'periodicite_id' => null,
    ]);

    $lignes = lignesMensuel('2026-06');

    expect($lignes['MENSUEL'][7])->toBe('Oui')
        ->and($lignes['TRI-NON'][7])->toBe('Non')
        ->and($lignes['TRI-OUI'][7])->toBe('Oui')
        ->and($lignes['ANNUEL-OUI'][7])->toBe('Oui')
        ->and($lignes['SANS-PERIODE'][7])->toBe('Non');
});

it('signale un excédent dépassé au-delà de la tolérance contractuelle', function (): void {
    $depasse = ContratMaintenance::factory()->create([
        'numero_contrat' => 'DEPASSE',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'depassement_autorise_minutes' => 1200,
    ]);

    $limite = ContratMaintenance::factory()->create([
        'numero_contrat' => 'LIMITE',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'depassement_autorise_minutes' => 1200,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $depasse->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => -1201,
    ]);

    // Pile sur le seuil : la tolérance n'est pas encore dépassée.
    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $limite->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => -1200,
    ]);

    $lignes = lignesMensuel('2026-06');

    expect($lignes['DEPASSE'][12])->toBe('Oui')
        ->and($lignes['LIMITE'][12])->toBe('Non');
});

it('signale les contrats à renouveler dans les trois mois du mois demandé', function (): void {
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'RENOUVELER',
        'date_debut' => '2024-01-01',
        // Dernier jour du 2e mois qui suit : dans la fenêtre.
        'date_fin' => '2026-08-31',
    ]);

    ContratMaintenance::factory()->create([
        'numero_contrat' => 'PAS-ENCORE',
        'date_debut' => '2024-01-01',
        // Un jour après la fenêtre.
        'date_fin' => '2026-09-01',
    ]);

    $lignes = lignesMensuel('2026-06');

    expect($lignes['RENOUVELER'][13])->toBe('Oui')
        ->and($lignes['PAS-ENCORE'][13])->toBe('Non');
});

it('ne calcule le surplus horaire qu’au-delà de deux mois de forfait', function (): void {
    $sous = ContratMaintenance::factory()->create([
        'numero_contrat' => 'SOUS-SEUIL',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 90,
    ]);

    $au = ContratMaintenance::factory()->create([
        'numero_contrat' => 'AU-DESSUS',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 90,
    ]);

    // 2 × 600 = 1200 minutes de seuil.
    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $sous->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => 1200,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $au->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => 1500,
    ]);

    $lignes = lignesMensuel('2026-06');

    expect($lignes['SOUS-SEUIL'][16])->toBe(0.0)
        ->and($lignes['SOUS-SEUIL'][17])->toBe(0.0);

    // 300 minutes de surplus = 5 h, valorisées au prix du forfait (formule
    // legacy : colonne F, pas le taux hors forfait malgré son nom).
    expect($lignes['AU-DESSUS'][16])->toBe(5.0)
        ->and($lignes['AU-DESSUS'][17])->toBe(450.0);
});

it('garde dans l’export mensuel un contrat dont le mois n’a pas été calculé', function (): void {
    ContratMaintenance::factory()->create([
        'numero_contrat' => 'JAMAIS-CALCULE',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
    ]);

    $ligne = lignesMensuel('2026-06')['JAMAIS-CALCULE'];

    expect($ligne[10])->toBe(MensuelContratsMaintenanceExport::NON_CALCULE)
        ->and($ligne[12])->toBeNull()  // Alerte excédent : indéterminable
        ->and($ligne[15])->toBeNull()  // À reporter en heures
        ->and($ligne[16])->toBe(0.0);  // Surplus horaire
});

it('totalise en fin de feuille les colonnes sommées par le legacy', function (): void {
    $premier = ContratMaintenance::factory()->create([
        'numero_contrat' => 'T1',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 80,
        'prix_heure_hors_forfait' => 90,
    ]);

    $second = ContratMaintenance::factory()->create([
        'numero_contrat' => 'T2',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
        'duree_forfait_minutes' => 600,
        'prix_forfait' => 80,
        'prix_heure_hors_forfait' => 90,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $premier->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => 1500,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $second->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => 600,
    ]);

    $totaux = totauxMensuel('2026-06');

    expect($totaux[0])->toBe('TOTAUX')
        ->and($totaux[6])->toBe(1600.0)  // Montant mensuel : 2 × 800
        ->and($totaux[14])->toBe(20.0)   // Quota : 2 × 10 h
        ->and($totaux[15])->toBe(35.0)   // À reporter : 25 h + 10 h
        ->and($totaux[16])->toBe(5.0)    // Surplus horaire : seul T1 dépasse
        ->and($totaux[17])->toBe(400.0); // Surplus valorisé : 5 h × prix_forfait (80), pas prix_heure_hors_forfait
});

it('n’écrit rien en base à la génération de l’export mensuel', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $contrat = ContratMaintenance::factory()->create([
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
    ]);

    HistoriqueSoldeContratMaintenance::factory()->create([
        'contrat_maintenance_id' => $contrat->id,
        'mois' => '2026-06-01',
        'a_reporter_minutes' => 120,
    ]);

    $avant = HistoriqueSoldeContratMaintenance::query()->get()->toArray();

    $this->get(route('admin.clients.export-mensuel-contrats-maintenance.generer', ['mois' => '2026-06']))
        ->assertOk();

    expect(HistoriqueSoldeContratMaintenance::query()->get()->toArray())->toBe($avant);
});

it('ne casse pas sur une raison sociale commençant par « = » (export mensuel)', function (): void {
    actingAsUserWith(['access admin', 'manage clients']);

    $client = Client::factory()->create(['raison_sociale' => '== ARRETE == Société X']);

    ContratMaintenance::factory()->create([
        'client_id' => $client->id,
        'numero_contrat' => '=SOMME(A1:A2)',
        'date_debut' => '2024-01-01',
        'date_fin' => '2030-01-01',
    ]);

    $this->get(route('admin.clients.export-mensuel-contrats-maintenance.generer', ['mois' => '2026-06']))
        ->assertOk();
});

it('refuse l’export mensuel sans la permission', function (): void {
    actingAsUserWith(['access admin']);

    $this->get(route('admin.clients.export-mensuel-contrats-maintenance'))->assertForbidden();
    $this->get(route('admin.clients.export-mensuel-contrats-maintenance.generer', ['mois' => '2026-06']))
        ->assertForbidden();
});
