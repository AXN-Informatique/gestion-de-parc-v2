<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\DemandeIntervention;
use App\Models\HistoriqueSoldeContratMaintenance;
use App\Models\IntervenantIntervention;
use App\Models\Intervention;
use App\Models\Site;
use Illuminate\Support\Facades\Gate;

/*
|--------------------------------------------------------------------------
| Portail client — suivi mensuel de contrat de maintenance (Lot 5)
|--------------------------------------------------------------------------
|
| Règles du lot, relevées dans `www/tache_lst.php` :
|
|  1. **Accès** : `$permissions['tache_lst'] = 3`, comme postes et éléments réseau/télécom (trait
|     App\Policies\Concerns\AccesPortailClient) : seul l'utilisateur simple d'un client « complexe » est bloqué.
|  2. **Lecture seule stricte, administrateur client compris** : le legacy désactive ses trois champs saisissables
|     pour tout compte client hors AXN. Aucune route d'écriture.
|  3. **Isolation multi-client** (`inc/restrictions.php`) : le contrat d'un autre client répond 403.
|  4. **Champs réservés à AXN** (`if ($LogProfil == "ADM")`) : « Plafonné à », « Solde Actuel » et « Plaf. » absents du portail.
|  5. **Excédent facturé** en texte calculé, seulement si le dépassement est validé ET le temps facturé non nul.
|  6. **Détail des interventions d'un mois** (`?mois=AAAA-MM`), chargé en AJAX dans le legacy.
|
| Vrai cycle HTTP (middleware `axn-auth-client` + session), comme aux Lots 1 à 4.
|
*/

/**
 * Session d'un administrateur client : le garde porte l'entreprise, la session lequel de ses deux comptes a servi (cf. LoginRequest).
 * Helper distinct de ceux des autres tests du portail : Pest les charge dans le même process (collision de noms).
 */
function sessionAdministrateurClientContrats(): array
{
    return ['espace_client.est_administrateur' => true];
}

it('affiche la liste et la fiche d’un contrat pour un client non complexe', function (): void {
    $client = Client::factory()->create(['est_complexe' => false]);
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'numero_contrat' => 'CM-20260001',
        'intitule' => 'Maintenance du parc siège',
        'date_debut' => '2026-01-01',
        'date_fin' => '2026-12-31',
        'duree_mois' => 12,
        'duree_forfait_minutes' => 600,
        'depassement_autorise_minutes' => 120,
        'acces_telemaintenance' => true,
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.list'))
        ->assertSuccessful()
        ->assertSee('CM-20260001')
        ->assertSee('Maintenance du parc siège', false);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful()
        ->assertSee('CM-20260001')
        // Les champs du résumé visibles au client : quota mensuel, excédent
        // autorisé, période, télémaintenance.
        ->assertSee('Quota mensuel')
        ->assertSee('10h00')
        ->assertSee('Excédent autorisé', false)
        ->assertSee('2h00')
        ->assertSee('01/01/2026')
        ->assertSee('31/12/2026')
        ->assertSee('Télémaintenance', false)
        ->assertSee('Incluse');
});

it('applique la règle d’accès des écrans de parc aux quatre profils client', function (bool $estComplexe, bool $estAdministrateur, bool $autorise): void {
    // Jeu de données plutôt qu'une boucle : `withSession()` après une requête déjà jouée redémarre la session et fait
    // perdre l'utilisateur de `actingAs()` (artefact du harnais, Lot 4). Une application neuve par combinaison l'évite.
    $client = Client::factory()->create(['est_complexe' => $estComplexe]);
    $contrat = ContratMaintenance::factory()->for($client)->create();

    $session = $estAdministrateur ? sessionAdministrateurClientContrats() : [];

    $liste = $this->actingAs($client, 'client')
        ->withSession($session)
        ->get(route('espace-client.contrats-maintenance.list'));

    $fiche = $this->actingAs($client, 'client')
        ->withSession($session)
        ->get(route('espace-client.contrats-maintenance.show', $contrat));

    if ($autorise) {
        $liste->assertSuccessful();
        $fiche->assertSuccessful();
    } else {
        $liste->assertForbidden();
        $fiche->assertForbidden();
    }
})->with([
    // Seul cas bloqué : l'utilisateur simple d'un client complexe (rôle 4 du
    // legacy face à `$permissions['tache_lst'] = 3`).
    'client simple, compte utilisateur' => [false, false, true],
    'client simple, compte administrateur' => [false, true, true],
    'client complexe, compte utilisateur' => [true, false, false],
    'client complexe, compte administrateur' => [true, true, true],
]);

it('refuse l’accès au contrat d’un autre client', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($autre)->create();

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertForbidden();
});

it('ne liste que les contrats du client connecté', function (): void {
    $client = Client::factory()->create();
    $autre = Client::factory()->create();

    ContratMaintenance::factory()->for($client)->create(['numero_contrat' => 'CM-A-MOI']);
    ContratMaintenance::factory()->for($autre)->create(['numero_contrat' => 'CM-A-LAUTRE']);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.list'))
        ->assertSuccessful()
        ->assertSee('CM-A-MOI')
        ->assertDontSee('CM-A-LAUTRE');
});

it('n’expose aucun champ réservé à AXN sur les écrans du portail', function (): void {
    // Legacy : trois blocs `if ($LogProfil == "ADM")` — colonne « Plafonné à » du
    // résumé, colonnes « Solde Actuel » et « Plaf. » de la synthèse mensuelle.
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'numero_contrat' => 'CM-PLAFOND',
        'est_plafonne' => true,
        // 16h27, valeur volontairement distinctive : elle ne doit apparaître
        // nulle part côté client.
        'plafond_minutes' => 987,
        'duree_forfait_minutes' => 600,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->for($contrat)->create([
        'mois' => '2026-03-01',
        'solde_debut_minutes' => 600,
        'a_reporter_minutes' => 300,
        'est_plafonne' => true,
    ]);

    $fiche = $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful();

    $fiche->assertDontSee('Plafonné', false)
        ->assertDontSee('Plafond')
        ->assertDontSee('Plaf.')
        ->assertDontSee('16h27')
        ->assertDontSee('Solde Actuel', false)
        ->assertDontSee('Solde actuel', false)
        // Et pas davantage le bouton AXN de recalcul.
        ->assertDontSee('Recalculer');

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.list'))
        ->assertSuccessful()
        ->assertDontSee('Plafonné', false)
        ->assertDontSee('16h27');
});

it('n’affiche l’excédent facturé que si le dépassement a été validé', function (): void {
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'duree_forfait_minutes' => 600,
        'est_plafonne' => false,
    ]);

    // Mois non validé : un excédent est bien saisi en base, mais il ne doit pas
    // s'afficher (legacy : `&& $valid_excedent == "1"`).
    HistoriqueSoldeContratMaintenance::factory()->for($contrat)->create([
        'mois' => '2026-01-01',
        'solde_debut_minutes' => 600,
        'excedent_facture_minutes' => 75,
        'depassement_valide' => false,
        'a_reporter_minutes' => 600,
    ]);

    $reponse = $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful();

    // 75 minutes = 1h15 : aucune trace de ce texte tant que le dépassement
    // n'est pas validé.
    $reponse->assertDontSee('1h15');

    // Mois validé avec un temps non nul : le texte calculé s'affiche.
    HistoriqueSoldeContratMaintenance::factory()->for($contrat)->create([
        'mois' => '2026-02-01',
        'solde_debut_minutes' => 600,
        'excedent_facture_minutes' => 150,
        'depassement_valide' => true,
        'a_reporter_minutes' => 600,
    ]);

    // Mois validé mais à zéro : rien non plus (legacy : `($heure != "00" ||
    // $minute != "00")`).
    HistoriqueSoldeContratMaintenance::factory()->for($contrat)->create([
        'mois' => '2026-04-01',
        'solde_debut_minutes' => 660,
        'excedent_facture_minutes' => 0,
        'depassement_valide' => true,
        'a_reporter_minutes' => 660,
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful()
        ->assertSee('2h30')
        ->assertDontSee('1h15')
        // Aucun champ de saisie dans la synthèse, contrairement au legacy (`disabled` + `display:none`). Le seul `<input>` est le
        // jeton CSRF de déconnexion du layout : assertions ciblées sur les noms de champs legacy.
        ->assertDontSee('excedent_facture', false)
        ->assertDontSee('valide_excedent', false)
        ->assertDontSee('commentaire_excedent', false)
        ->assertDontSee('plafonnement', false);
});

it('affiche la consommation mensuelle calculée à partir des interventions du contrat', function (): void {
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create(['duree_forfait_minutes' => 600]);
    $demande = DemandeIntervention::factory()->for($client)->create();

    HistoriqueSoldeContratMaintenance::factory()->for($contrat)->create([
        'mois' => '2026-05-01',
        'solde_debut_minutes' => 600,
        'a_reporter_minutes' => 480,
    ]);

    $intervention = Intervention::factory()
        ->for($demande)
        ->for($contrat)
        ->create([
            'date_realisation' => '2026-05-12',
            'duree_trajet_minutes' => 30,
        ]);

    IntervenantIntervention::factory()->for($intervention)->create([
        'duree_bureau_minutes' => 30,
        'duree_site_minutes' => 60,
    ]);

    // 30 + 30 + 60 = 120 minutes, soit 2h00 — même définition que le service de
    // calcul (somme des `dureeTotaleMinutes()` du mois).
    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful()
        ->assertSee('2h00');
});

it('affiche le détail des interventions du mois demandé, avec un lien vers la demande', function (): void {
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();
    $site = Site::factory()->for($client)->create(['nom' => 'SITE-BORDEAUX']);

    $demande = DemandeIntervention::factory()->for($client)->create([
        'titre' => 'Sauvegarde qui échoue la nuit',
        'numero_ticket_client' => 4242,
    ]);

    Intervention::factory()->for($demande)->for($contrat)->create([
        'date_realisation' => '2026-06-15',
        'numero_sequence' => 2,
        'duree_trajet_minutes' => 0,
        'site_id' => $site->id,
    ]);

    // Une intervention d'un autre mois, qui ne doit pas apparaître dans le
    // détail demandé.
    $autreDemande = DemandeIntervention::factory()->for($client)->create([
        'titre' => 'Hors du mois demandé',
    ]);
    Intervention::factory()->for($autreDemande)->for($contrat)->create([
        'date_realisation' => '2026-07-03',
    ]);

    $reponse = $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', [
            'contrat_maintenance' => $contrat,
            'mois' => '2026-06',
        ]))
        ->assertSuccessful();

    $reponse->assertSee('Détail du mois 06/2026', false)
        ->assertSee('Sauvegarde qui échoue la nuit', false)
        ->assertSee('SITE-BORDEAUX')
        ->assertSee('4242')
        ->assertSee('15/06/2026')
        ->assertDontSee('Hors du mois demandé', false)
        // Lien vers la fiche de la demande d'intervention (route du Lot 1).
        ->assertSee(route('espace-client.demandes-interventions.edit', $demande), false);

    // Sans paramètre `mois`, aucun bloc de détail.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful()
        ->assertDontSee('Détail du mois', false);

    // Paramètre mal formé : ignoré, pas d'erreur.
    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', [
            'contrat_maintenance' => $contrat,
            'mois' => 'juin-2026',
        ]))
        ->assertSuccessful()
        ->assertDontSee('Détail du mois', false);
});

it('ne montre pas les interventions d’un autre contrat dans le détail d’un mois', function (): void {
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create();
    $autreContrat = ContratMaintenance::factory()->for($client)->create();

    $demande = DemandeIntervention::factory()->for($client)->create(['titre' => 'SUR-CE-CONTRAT']);
    Intervention::factory()->for($demande)->for($contrat)->create(['date_realisation' => '2026-08-04']);

    $autreDemande = DemandeIntervention::factory()->for($client)->create(['titre' => 'SUR-UN-AUTRE-CONTRAT']);
    Intervention::factory()->for($autreDemande)->for($autreContrat)->create(['date_realisation' => '2026-08-05']);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', [
            'contrat_maintenance' => $contrat,
            'mois' => '2026-08',
        ]))
        ->assertSuccessful()
        ->assertSee('SUR-CE-CONTRAT')
        ->assertDontSee('SUR-UN-AUTRE-CONTRAT');
});

it('n’expose aucune route d’écriture sur les contrats de maintenance', function (): void {
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'numero_contrat' => 'CM-ORIGINE',
        'duree_forfait_minutes' => 600,
    ]);

    // Les deux seules routes du groupe sont en GET : PUT/POST/DELETE sur la fiche
    // répondent 405, et aucune URL d'écriture n'existe (404).
    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientContrats())
        ->put(route('espace-client.contrats-maintenance.show', $contrat), ['numero_contrat' => 'PIRATE'])
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientContrats())
        ->post(route('espace-client.contrats-maintenance.show', $contrat), ['numero_contrat' => 'PIRATE'])
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientContrats())
        ->delete(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertMethodNotAllowed();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientContrats())
        ->post('/espace-client/contrats-maintenance/'.$contrat->id.'/synthese/recalculer')
        ->assertNotFound();

    $this->actingAs($client, 'client')
        ->withSession(sessionAdministrateurClientContrats())
        ->post('/espace-client/contrats-maintenance/'.$contrat->id.'/modifier', ['numero_contrat' => 'PIRATE'])
        ->assertNotFound();

    expect($contrat->fresh()->numero_contrat)->toBe('CM-ORIGINE');

    // La policy refuse aussi l'écriture, administrateur client compris : corrige l'ambiguïté de
    // `doc/analyse-metier/08-taches-interventions.md` sur les champs « excédent validé » et commentaire.
    $this->withSession(sessionAdministrateurClientContrats());

    expect(Gate::forUser($client)->allows('update', $contrat))->toBeFalse()
        ->and(Gate::forUser($client)->allows('create', ContratMaintenance::class))->toBeFalse();
});

it('affiche l’entrée de menu et la carte du tableau de bord du contrat de maintenance', function (): void {
    $clientSimple = Client::factory()->create(['est_complexe' => false]);

    $this->actingAs($clientSimple, 'client')
        ->get(route('espace-client.dashboard'))
        ->assertSuccessful()
        ->assertSee('Mes contrats de maintenance', false)
        ->assertSee('Contrats de maintenance')
        ->assertSee(route('espace-client.contrats-maintenance.list'), false)
        // L'encart « pas encore disponible » du tableau de bord n'a plus lieu
        // d'être : c'était le dernier domaine manquant.
        ->assertDontSee('n’est pas encore disponible', false);
});

it('masque l’entrée de contrat de maintenance pour l’utilisateur simple d’un client complexe', function (): void {
    // Même condition que les écrans de parc (trait AccesPortailClient). Test séparé : une application neuve par profil
    // (artefact du harnais, Lot 4, cf. `actingAs()` après une requête).
    $clientComplexe = Client::factory()->complexe()->create();

    $this->actingAs($clientComplexe, 'client')
        ->get(route('espace-client.dashboard'))
        ->assertSuccessful()
        ->assertDontSee('Mes contrats de maintenance', false)
        ->assertDontSee('Contrats de maintenance');
});

it('ne déclenche aucun recalcul ni aucune écriture à la consultation', function (): void {
    // Écart central hérité du back-office : le legacy réécrivait tout
    // l'historique du contrat à chaque consultation d'un suivi.
    $client = Client::factory()->create();
    $contrat = ContratMaintenance::factory()->for($client)->create([
        'date_debut' => '2026-01-01',
        'duree_mois' => 12,
        'duree_forfait_minutes' => 600,
    ]);

    HistoriqueSoldeContratMaintenance::factory()->for($contrat)->create([
        'mois' => '2026-01-01',
        'solde_debut_minutes' => 600,
        'a_reporter_minutes' => 600,
    ]);

    $this->actingAs($client, 'client')
        ->get(route('espace-client.contrats-maintenance.show', $contrat))
        ->assertSuccessful();

    // Une seule ligne avant, une seule après : aucune ligne créée pour les 11
    // autres mois du contrat.
    expect(HistoriqueSoldeContratMaintenance::where('contrat_maintenance_id', $contrat->id)->count())
        ->toBe(1);
});
