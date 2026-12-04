<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur de la situation de tous les contrats de maintenance à la date du jour
 * (legacy `suivi_cm_a_la_date_du_jour.php`).
 *
 * Une ligne par contrat, hors contrat « hors CM » (`ContratMaintenance::ID_HORS_CM`, legacy
 * `WHERE id_cm <> 1`).
 *
 * Écarts assumés avec le legacy :
 * 1. Aucun recalcul de solde : l'export lit l'historique persisté, il n'écrit rien (le moteur
 *    unique est CalculSyntheseContratMaintenance, déclenché par un recalcul explicite).
 * 2. Aucune formule vivante (`=SI(AUJOURDHUI()<…)` legacy) : tout est calculé en PHP,
 *    NeutraliseLesFormules évite l'injection. Le `*24` legacy n'est pas métier : quota en
 *    heures tant que le contrat court, 0 sinon.
 *
 * Prix : le montant mensuel repose sur `prix_forfait` (legacy `t90_contrat_maintenance.prix`),
 * pas sur `prix_unitaire_ht` (legacy `unite`, renseignée sur 71 contrats sur 903).
 *
 * WithStrictNullComparison : un 0 ne se confond pas avec « solde indisponible » (null).
 */
class SituationContratsMaintenanceExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    use FormateLeTableur;
    use NeutraliseLesFormules;

    /**
     * Attribut ajouté par la requête : report de fin de mois de la dernière ligne d'historique calculée à ce jour.
     */
    private const string COLONNE_SOLDE = 'solde_actuel_minutes';

    private readonly CarbonImmutable $aujourdhui;

    public function __construct(?CarbonImmutable $aujourdhui = null)
    {
        $this->aujourdhui = $aujourdhui ?? CarbonImmutable::today();
    }

    /**
     * Tous les contrats sauf « hors CM », triés par raison sociale puis numéro, avec tri
     * secondaire sur la clé primaire (parcours par tranches).
     *
     * Le solde vient d'une sous-requête corrélée : la ligne la plus récente déjà calculée à ce
     * jour, pas forcément le mois en cours. Sans historique : `null`, distinct de 0 minute.
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        return ContratMaintenance::query()
            ->select('contrats_maintenance.*')
            ->addSelect([
                self::COLONNE_SOLDE => HistoriqueSoldeContratMaintenance::query()
                    ->select('a_reporter_minutes')
                    ->whereColumn('historiques_solde_contrat_maintenance.contrat_maintenance_id', 'contrats_maintenance.id')
                    ->where('historiques_solde_contrat_maintenance.mois', '<=', $this->aujourdhui->toDateString())
                    ->orderByDesc('historiques_solde_contrat_maintenance.mois')
                    ->limit(1),
            ])
            ->join('clients', 'clients.id', '=', 'contrats_maintenance.client_id')
            ->where('contrats_maintenance.id', '!=', ContratMaintenance::ID_HORS_CM)
            ->with(['client', 'periodicite', 'paiement'])
            ->orderBy('clients.raison_sociale')
            ->orderBy('contrats_maintenance.numero_contrat')
            ->orderBy('contrats_maintenance.id');
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'C:C' => self::FORMAT_DATE,
            'D:D' => self::FORMAT_DATE,
            'G:G' => self::FORMAT_DECIMAL,
            'H:H' => self::FORMAT_EURO,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function headings(): array
    {
        return [
            'N° de contrat',
            'Client',
            'Date de début',
            'Date de fin',
            'Périodicité',
            'Mode de paiement',
            'Quota mensuel (heures)',
            'Montant mensuel (€)',
            'Solde actuel',
            'Statut',
        ];
    }

    /**
     * @param  ContratMaintenance  $row
     * @return array<array-key, mixed>
     */
    public function map(mixed $row): array
    {
        $termine = $this->estTermine($row);
        $quotaHeures = $termine ? 0.0 : round($row->duree_forfait_minutes / 60, 2);

        return [
            $row->numero_contrat,
            $row->client?->raison_sociale,
            $this->dateExcel($row->date_debut),
            $this->dateExcel($row->date_fin),
            $row->periodicite?->libelle,
            $row->paiement?->libelle,
            $quotaHeures,
            round($quotaHeures * (float) ($row->prix_forfait ?? 0), 2),
            $this->soldeActuel($row),
            $termine ? 'Terminé' : null,
        ];
    }

    /**
     * Un contrat dont la date de fin est passée ne porte plus ni quota ni montant mensuel.
     * Écart d'un jour avec le legacy (`AUJOURDHUI() < date_fin`) : le dernier jour fait partie du contrat.
     */
    private function estTermine(ContratMaintenance $contrat): bool
    {
        return $contrat->date_fin->lessThan($this->aujourdhui);
    }

    /**
     * Solde du contrat déjà persisté, en heures et minutes lisibles. `null` (cellule vide)
     * sans historique calculé : absence de calcul, pas solde de 0.
     */
    private function soldeActuel(ContratMaintenance $contrat): ?string
    {
        $minutes = $contrat->getAttribute(self::COLONNE_SOLDE);

        return $minutes === null ? null : duree_heures_minutes((int) $minutes);
    }
}
