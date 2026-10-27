<?php

declare(strict_types=1);

use App\Enums\FamilleListe;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Liste;
use App\Services\Dashboard\StatistiquesDemandesInterventions;

/*
|--------------------------------------------------------------------------
| Agrégats du tableau de bord : histogramme mensuel et répartition par état
|--------------------------------------------------------------------------
|
| Tous clients confondus. Les dates sont posées au milieu du mois (jour 5) pour
| ne pas dépendre du jour d'exécution des tests.
|
*/

it('compte les demandes par mois sur les six derniers mois et ignore les plus anciennes', function (): void {
    $client = Client::factory()->create();
    $premierDuMois = now()->startOfMonth();

    DemandeIntervention::factory()->for($client)->count(2)->create([
        'created_at' => $premierDuMois->copy()->subMonths(5)->addDays(4),
    ]);
    DemandeIntervention::factory()->for($client)->create([
        'created_at' => $premierDuMois->copy()->subMonths(6)->addDays(4),
    ]);
    DemandeIntervention::factory()->for($client)->create(['created_at' => now()]);

    $histogramme = app(StatistiquesDemandesInterventions::class)->histogrammeParMois();

    expect($histogramme['labels'])->toHaveCount(6)
        ->and($histogramme['values'])->toBe([2, 0, 0, 0, 0, 1]);
});

it('renvoie six mois à zéro quand aucune demande n’existe', function (): void {
    $histogramme = app(StatistiquesDemandesInterventions::class)->histogrammeParMois();

    expect($histogramme['values'])->toBe([0, 0, 0, 0, 0, 0]);
});

it('répartit les demandes par état, avec « Sans état » comme segment à part', function (): void {
    $client = Client::factory()->create();
    $nonTraitee = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Non traitée']);
    $terminee = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => 'Terminé']);

    DemandeIntervention::factory()->for($client)->count(2)->create(['etat_id' => $nonTraitee->id]);
    DemandeIntervention::factory()->for($client)->create(['etat_id' => $terminee->id]);
    DemandeIntervention::factory()->for($client)->create(['etat_id' => null]);

    $segments = app(StatistiquesDemandesInterventions::class)->repartitionParEtat();

    expect($segments)->toBe([
        ['label' => 'Non traitée', 'value' => 2],
        ['label' => 'Sans état', 'value' => 1],
        ['label' => 'Terminé', 'value' => 1],
    ]);
});

it('regroupe sous « Autres » les états au-delà des quatre premiers', function (): void {
    $client = Client::factory()->create();

    foreach (['Non traitée', 'En cours', 'En attente', 'Planifiée', 'Traité'] as $index => $libelle) {
        $etat = Liste::factory()->famille(FamilleListe::EtatTache)->create(['libelle' => $libelle]);
        DemandeIntervention::factory()->for($client)->count($index + 1)->create(['etat_id' => $etat->id]);
    }
    DemandeIntervention::factory()->for($client)->create(['etat_id' => null]);

    $segments = app(StatistiquesDemandesInterventions::class)->repartitionParEtat();

    expect($segments)->toBe([
        ['label' => 'Traité', 'value' => 5],
        ['label' => 'Planifiée', 'value' => 4],
        ['label' => 'En attente', 'value' => 3],
        ['label' => 'En cours', 'value' => 2],
        ['label' => 'Autres', 'value' => 2],
    ]);
});

it('renvoie une répartition vide quand aucune demande n’existe', function (): void {
    expect(app(StatistiquesDemandesInterventions::class)->repartitionParEtat())->toBe([]);
});
