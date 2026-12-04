<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur mensuel détaillé des contrats de maintenance (legacy `suivi_cm_csv.php`).
 *
 * Une ligne par contrat en cours au mois demandé : échéance de facturation, solde à reporter,
 * alertes de dépassement et de renouvellement, valorisation du surplus horaire.
 *
 * Périmètre : `date_fin >= premier jour du mois demandé`, contrat « hors CM » inclus
 * (le legacy ne l'excluait pas ici, contrairement à SituationContratsMaintenanceExport).
 *
 * Écarts assumés avec le legacy :
 * 1. Aucun recalcul de solde : l'export lit la ligne d'historique du mois, il n'écrit rien
 *    (le legacy réécrivait tout l'historique). Le recalcul passe par CalculSyntheseContratMaintenance.
 * 2. Aucune formule vivante : tout est calculé en PHP, NeutraliseLesFormules évite l'injection.
 *    Les colonnes « en heures » viennent des minutes stockées (le `*24` legacy n'est pas métier).
 *
 * Prix : le montant mensuel repose sur `prix_forfait` (legacy `t90_contrat_maintenance.prix`),
 * pas sur `prix_unitaire_ht` (legacy `unite`). Le surplus est valorisé au prix du forfait, pas à
 * `prix_hors_forfait` (formule legacy `(P+(-2)*O)*F`) : reproduit tel quel.
 *
 * FromCollection (et non FromQuery) car la ligne de totaux dépend de toutes les lignes ; elle est
 * placée en fin de feuille (`WithHeadings` est résolu avant le parcours).
 */
class MensuelContratsMaintenanceExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles
{
    use FormateLeTableur;
    use NeutraliseLesFormules;

    /**
     * Mention des colonnes dérivées de l'historique quand aucun calcul n'existe pour ce contrat
     * et ce mois : un 0 serait trompeur (solde nul et absence de calcul diffèrent).
     */
    public const string NON_CALCULE = 'Non calculé';

    /**
     * Le mois demandé, ramené à son premier jour.
     */
    private readonly CarbonImmutable $mois;

    public function __construct(CarbonImmutable $mois)
    {
        $this->mois = $mois->startOfMonth();
    }

    /**
     * Lignes de l'export, déjà mises en forme, suivies de la ligne de totaux.
     *
     * @return Collection<int, array<int, mixed>>
     */
    public function collection(): Collection
    {
        $lignes = $this->contrats()->map(fn (ContratMaintenance $contrat): array => $this->ligne($contrat));

        return $lignes->push($this->totaux($lignes))->values();
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'C:C' => self::FORMAT_DATE,
            'D:D' => self::FORMAT_DATE,
            'F:F' => self::FORMAT_EURO,
            'G:G' => self::FORMAT_EURO,
            'L:L' => self::FORMAT_EURO,
            'O:O' => self::FORMAT_DECIMAL,
            'P:P' => self::FORMAT_DECIMAL,
            'Q:Q' => self::FORMAT_DECIMAL,
            'R:R' => self::FORMAT_EURO,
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
            'Quota mensuel',
            'Prix du forfait (€)',
            'Montant mensuel (€)',
            'Échéance de facturation ce mois',
            'Périodicité',
            'Mode de paiement',
            'À reporter',
            'Taux horaire hors forfait (€)',
            'Excédent dépassé',
            'À renouveler',
            'Quota mensuel (heures)',
            'À reporter (heures)',
            'Surplus horaire (heures)',
            'Surplus valorisé (€)',
        ];
    }

    /**
     * Contrats en cours au mois demandé, triés par raison sociale puis numéro de contrat.
     * Le report du mois est ramené par sous-requête corrélée (`null` si pas d'historique).
     *
     * @return Collection<int, ContratMaintenance>
     */
    private function contrats(): Collection
    {
        return ContratMaintenance::query()
            ->select('contrats_maintenance.*')
            ->addSelect([
                'a_reporter_mois_minutes' => HistoriqueSoldeContratMaintenance::query()
                    ->select('a_reporter_minutes')
                    ->whereColumn('historiques_solde_contrat_maintenance.contrat_maintenance_id', 'contrats_maintenance.id')
                    ->where('historiques_solde_contrat_maintenance.mois', $this->mois->toDateString())
                    ->limit(1),
            ])
            ->join('clients', 'clients.id', '=', 'contrats_maintenance.client_id')
            ->where('contrats_maintenance.date_fin', '>=', $this->mois->toDateString())
            ->with(['client', 'periodicite', 'paiement'])
            ->orderBy('clients.raison_sociale')
            ->orderBy('contrats_maintenance.numero_contrat')
            ->orderBy('contrats_maintenance.id')
            ->get();
    }

    /**
     * @return array<int, mixed>
     */
    private function ligne(ContratMaintenance $contrat): array
    {
        // Contrat qui s'achève dans le mois : plus facturé ensuite, le legacy neutralise donc
        // montant, échéance, périodicité, mode de paiement et colonnes décimales du surplus.
        $sortant = $this->sortAuMoisDemande($contrat);

        $aReporter = $this->aReporterMinutes($contrat);

        $quotaHeures = $sortant ? 0.0 : round($contrat->duree_forfait_minutes / 60, 2);

        $aReporterHeures = match (true) {
            $sortant => 0.0,
            $aReporter === null => null,
            default => round($aReporter / 60, 2),
        };

        $surplusMinutes = $this->surplusMinutes($contrat, $sortant ? null : $aReporter);
        $tauxHorsForfait = (float) ($contrat->prix_heure_hors_forfait ?? 0);
        $prixForfait = (float) ($contrat->prix_forfait ?? 0);

        return [
            $contrat->numero_contrat,
            $contrat->client?->raison_sociale,
            $this->dateExcel($contrat->date_debut),
            $this->dateExcel($contrat->date_fin),
            duree_heures_minutes($contrat->duree_forfait_minutes),
            $prixForfait,
            round($quotaHeures * $prixForfait, 2),
            $sortant ? null : $this->libelleOuiNon($this->echeanceCeMois($contrat)),
            $sortant ? null : $contrat->periodicite?->libelle,
            $sortant ? null : $contrat->paiement?->libelle,
            $aReporter === null ? self::NON_CALCULE : duree_heures_minutes($aReporter),
            $tauxHorsForfait,
            $aReporter === null ? null : $this->libelleOuiNon($aReporter < -$contrat->depassement_autorise_minutes),
            $this->libelleOuiNon($this->aRenouveler($contrat)),
            $quotaHeures,
            $aReporterHeures,
            round($surplusMinutes / 60, 2),
            // Valorisé au prix du forfait (colonne F legacy `prix_forfait`), pas au taux hors
            // forfait : fidèle à la formule legacy `(P+(-2)*O)*F` de `www/suivi_cm_csv.php`.
            round($surplusMinutes / 60 * $prixForfait, 2),
        ];
    }

    /**
     * Ligne de totaux (cinq `=SOMME(…)` legacy) : montant mensuel, quota en heures, à reporter
     * en heures, surplus horaire et surplus valorisé.
     *
     * @param  Collection<int, array<int, mixed>>  $lignes
     * @return array<int, mixed>
     */
    private function totaux(Collection $lignes): array
    {
        $somme = static fn (int $colonne): float => round(
            $lignes->sum(static fn (array $ligne): float => (float) ($ligne[$colonne] ?? 0)),
            2,
        );

        $totaux = array_fill(0, 18, null);
        $totaux[0] = 'TOTAUX';

        foreach ([6, 14, 15, 16, 17] as $colonne) {
            $totaux[$colonne] = $somme($colonne);
        }

        return $totaux;
    }

    /**
     * Report de fin de mois du contrat pour le mois demandé. Un contrat qui démarre le premier
     * jour du mois suivant n'a aucun mois calculé : son solde de début est reporté (règle legacy).
     */
    private function aReporterMinutes(ContratMaintenance $contrat): ?int
    {
        if ($contrat->date_debut->equalTo($this->mois->addMonth())) {
            return $contrat->solde_initial_minutes;
        }

        $minutes = $contrat->getAttribute('a_reporter_mois_minutes');

        return $minutes === null ? null : (int) $minutes;
    }

    /**
     * Le contrat arrive à échéance dans le mois demandé.
     */
    private function sortAuMoisDemande(ContratMaintenance $contrat): bool
    {
        return $contrat->date_fin->format('Y-m') === $this->mois->format('Y-m');
    }

    /**
     * Une échéance de facturation tombe-t-elle sur le mois demandé ?
     *
     * La facturation vise le mois suivant ; l'écart en mois avec le début du contrat décide,
     * selon la périodicité (modulos 3, 6, 12). Le legacy ignorait les années, sans effet sur ces
     * modulos : l'écart complet est calculé ici.
     */
    private function echeanceCeMois(ContratMaintenance $contrat): bool
    {
        $libelle = $contrat->periodicite?->libelle;

        if ($libelle === 'Mensuel') {
            return true;
        }

        $pas = match ($libelle) {
            'Trimestriel' => 3,
            'Semestriel' => 6,
            'Annuel' => 12,
            default => null,
        };

        if ($pas === null) {
            return false;
        }

        $facturation = $this->mois->addMonth();
        $debut = $contrat->date_debut;

        $ecart = ($facturation->year - $debut->year) * 12 + ($facturation->month - $debut->month);

        return $ecart % $pas === 0;
    }

    /**
     * Le contrat est-il à renouveler ?
     *
     * Legacy : `date_fin <= DATE(ANNEE(solde_au); MOIS(solde_au) + 3; 0)`. Avec le périmètre,
     * cela désigne les contrats qui s'achèvent dans les trois mois à compter du mois demandé.
     */
    private function aRenouveler(ContratMaintenance $contrat): bool
    {
        return $contrat->date_fin->lessThanOrEqualTo($this->mois->addMonths(2)->endOfMonth());
    }

    /**
     * Surplus horaire : part du report qui dépasse deux mois de forfait cumulés.
     * Sous le seuil (report non calculé ou contrat sortant), il vaut 0.
     */
    private function surplusMinutes(ContratMaintenance $contrat, ?int $aReporter): int
    {
        if ($aReporter === null) {
            return 0;
        }

        return max(0, $aReporter - 2 * $contrat->duree_forfait_minutes);
    }

    private function libelleOuiNon(bool $valeur): string
    {
        return $valeur ? 'Oui' : 'Non';
    }
}
