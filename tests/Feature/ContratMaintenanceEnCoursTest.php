<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\ContratMaintenance;

/*
| `enCours` compare des colonnes DATE au jour courant sans `whereDate()` (qui
| neutralisait leurs index) : les bornes du jour doivent rester incluses.
*/

it('inclut les contrats qui commencent ou se terminent aujourd’hui, à toute heure', function (): void {
    $this->travelTo(now()->setTime(18, 30));
    $client = Client::factory()->create();
    // L'id 1 est le contrat fictif « hors contrat », exclu par enCours : on ne le donne à aucun contrat testé.
    ContratMaintenance::factory()->for($client)->create(['id' => ContratMaintenance::ID_HORS_CM]);

    $finitAujourdhui = ContratMaintenance::factory()->for($client)->create([
        'date_debut' => today()->subYear()->toDateString(),
        'date_fin' => today()->toDateString(),
    ]);
    $commenceAujourdhui = ContratMaintenance::factory()->for($client)->create([
        'date_debut' => today()->toDateString(),
        'date_fin' => today()->addYear()->toDateString(),
    ]);
    $termine = ContratMaintenance::factory()->for($client)->create([
        'date_debut' => today()->subYears(2)->toDateString(),
        'date_fin' => today()->subDay()->toDateString(),
    ]);

    expect(ContratMaintenance::query()->enCours()->pluck('id')->all())
        ->toContain($finitAujourdhui->id, $commenceAujourdhui->id)
        ->not->toContain($termine->id);
});

it('classe à renouveler un contrat qui se termine aujourd’hui ou dans 30 jours, pas hier ni au-delà', function (): void {
    $this->travelTo(now()->setTime(18, 30));
    $client = Client::factory()->create();
    ContratMaintenance::factory()->for($client)->create(['id' => ContratMaintenance::ID_HORS_CM, 'date_fin' => today()->subYear()]);

    $contrat = fn (int $jours): ContratMaintenance => ContratMaintenance::factory()->for($client)->create([
        'date_debut' => today()->subYear()->toDateString(),
        'date_fin' => today()->addDays($jours)->toDateString(),
    ]);

    $aujourdhui = $contrat(0);
    $dernierJour = $contrat(ContratMaintenance::JOURS_ECHEANCE_PROCHE);
    $hier = $contrat(-1);
    $auDela = $contrat(ContratMaintenance::JOURS_ECHEANCE_PROCHE + 1);

    expect(ContratMaintenance::query()->procheEcheance()->pluck('id')->all())
        ->toContain($aujourdhui->id, $dernierJour->id)
        ->not->toContain($hier->id)
        ->not->toContain($auDela->id);
});
