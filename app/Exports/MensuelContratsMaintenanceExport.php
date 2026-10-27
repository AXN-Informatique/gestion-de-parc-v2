<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur mensuel détaillé des contrats de maintenance (legacy
 * `suivi_cm_csv.php`, qui produisait une table HTML servie en
 * `application/vnd.ms-excel` malgré son nom).
 *
 * Une ligne par contrat encore en cours au mois demandé, avec échéance de
 * facturation, solde à reporter, alertes de dépassement et de renouvellement,
 * et valorisation du surplus horaire.
 *
 * **Périmètre** : tous les contrats dont `date_fin >= premier jour du mois
 * demandé`, y compris le contrat « hors CM ». Contrairement à
 * SituationContratsMaintenanceExport, le legacy ne l'excluait pas ici (son seul
 * filtre est la date de fin) — vérifié par lecture directe de
 * `www/suivi_cm_csv.php`, comportement reproduit tel quel.
 *
 * **Deux écarts de fond, assumés, par rapport au legacy :**
 *
 * 1. *Aucun calcul de solde n'est refait ici.* Le legacy appelait
 *    `calcul_synthese_contrat()` pour chaque contrat listé, ce qui réécrivait en
 *    base l'historique mensuel complet de tous les contrats exportés — une
 *    simple consultation modifiait les données. Cet export se contente de
 *    **lire** la ligne d'historique du mois demandé ; générer l'export n'écrit
 *    rien. Le recalcul reste déclenché explicitement, via le seul moteur du
 *    projet (App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance).
 * 2. *Aucune formule vivante.* Le legacy écrivait des formules `=SI(…)` dans six
 *    colonnes et cinq sommes `=SOMME(…)` dans sa ligne de totaux : le fichier se
 *    recalculait à chaque ouverture. Tout est calculé ici en PHP à la
 *    génération, et NeutraliseLesFormules garantit qu'aucune donnée saisie ne
 *    redevient une formule (injection de formule).
 *
 * Le `*24` des formules legacy convertit en heures une valeur TIME sérialisée
 * par Excel en fraction de jour : ce n'est pas une règle métier, d'où les
 * colonnes « en heures » calculées directement depuis les minutes stockées.
 *
 * **Attention au prix employé** : la colonne « Prix » du legacy, et donc le
 * montant mensuel qui en découle, reposent sur `prix_forfait` et non sur
 * `prix_unitaire_ht` malgré son nom. Le champ que le formulaire legacy intitule
 * « Prix unitaire » est la colonne `t90_contrat_maintenance.prix`, que
 * `php artisan contrats-maintenance:import` verse dans `prix_forfait` ;
 * `prix_unitaire_ht` reçoit la colonne legacy `unite`, que le formulaire
 * n'expose pas et qui n'est renseignée que sur 71 contrats sur 903.
 *
 * **Surplus valorisé au prix du forfait, pas au taux hors forfait** : vérifié
 * ligne à ligne dans `www/suivi_cm_csv.php`, la formule Excel legacy
 * (`(P+(-2)*O)*F`) référence la colonne `F` = `prix` = `prix_forfait`, jamais
 * `prix_hors_forfait` (colonne `L`, affichée séparément mais non utilisée dans
 * ce calcul) — contre-intuitif au vu du nom de la colonne, mais fidèle à la
 * source. Reproduit tel quel : ce n'est pas un bug legacy, pas une
 * amélioration à faire ici.
 *
 * FromCollection plutôt que FromQuery, contrairement aux autres exports du
 * projet : la ligne de totaux doit être émise dans la même feuille et dépend de
 * l'ensemble des lignes. Elle est placée **en fin de feuille** et non en tête
 * comme le legacy — `WithHeadings` est résolu avant que la collection ne soit
 * parcourue, un total en en-tête imposerait de parcourir les données deux fois.
 * La volumétrie le permet (environ 900 contrats au total, dont seule une partie
 * est encore en cours un mois donné).
 */
class MensuelContratsMaintenanceExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStrictNullComparison
{
    use NeutraliseLesFormules;

    /**
     * Mention portée par les colonnes dérivées de l'historique quand aucune
     * ligne n'a encore été calculée pour ce contrat et ce mois. Un 0 y serait
     * trompeur : un solde nul et une absence de calcul ne sont pas la même
     * chose.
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
     * Contrats encore en cours au mois demandé, triés par raison sociale puis
     * numéro de contrat.
     *
     * Le report du mois demandé est ramené par sous-requête corrélée : une seule
     * requête, et l'absence de ligne d'historique ressort à `null`
     * (`a_reporter_minutes` n'est jamais nul en base).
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
                    ->whereDate('historiques_solde_contrat_maintenance.mois', $this->mois->toDateString())
                    ->limit(1),
            ])
            ->join('clients', 'clients.id', '=', 'contrats_maintenance.client_id')
            ->whereDate('contrats_maintenance.date_fin', '>=', $this->mois->toDateString())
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
        // Contrat qui s'achève dans le mois demandé : il ne sera plus facturé au
        // titre de la période suivante, le legacy neutralise donc tout ce qui
        // relève de cette facturation (montant, échéance, périodicité, mode de
        // paiement, et les colonnes décimales dont dérive le surplus).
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
            $contrat->date_debut->format('d/m/Y'),
            $contrat->date_fin->format('d/m/Y'),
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
            // Valorisé au prix du forfait (colonne F du legacy), pas au taux
            // hors forfait affiché juste au-dessus — vérifié ligne à ligne dans
            // `www/suivi_cm_csv.php` : la formule Excel du surplus valorisé
            // (`(P+(-2)*O)*F`) référence bien la colonne F = `prix` =
            // `prix_forfait`, jamais la colonne L (`prix_hors_forfait`). Contre-
            // intuitif (le nom « hors forfait » suggérerait l'inverse) mais
            // fidèle à la source : ce n'est pas un bug, juste un choix legacy à
            // reproduire tel quel, pas à corriger.
            round($surplusMinutes / 60 * $prixForfait, 2),
        ];
    }

    /**
     * Ligne de totaux, sur les mêmes colonnes que les cinq `=SOMME(…)` du
     * legacy : montant mensuel, quota en heures, à reporter en heures, surplus
     * horaire et surplus valorisé.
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
     * Report de fin de mois du contrat pour le mois demandé.
     *
     * Cas particulier repris du legacy : un contrat qui démarre exactement au
     * premier jour du mois suivant (la date des « éléments de facturation »)
     * n'a par construction aucun mois calculé ; c'est son solde de début de
     * contrat qui est reporté.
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
     * Le mois de facturation est celui qui suit le mois demandé (les « éléments
     * de facturation au 1er du mois suivant » du legacy) ; l'écart en mois avec
     * le début du contrat décide, selon la périodicité.
     *
     * Le legacy comparait les seuls numéros de mois, sans les années
     * (`($mois_liste + 1) - $mois_debut`) : l'écart en diffère d'un multiple de
     * 12, ce qui ne change aucun des trois modulos utilisés (3, 6, 12). L'écart
     * complet est donc calculé ici, sans changer le résultat.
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
     * Legacy : `=SI(date_fin <= DATE(ANNEE(solde_au); MOIS(solde_au) + 3; 0); …)`,
     * c'est-à-dire le dernier jour du deuxième mois qui suit le mois demandé.
     * Combiné au périmètre (`date_fin >= 1er du mois demandé`), cela désigne les
     * contrats qui s'achèvent dans les trois mois à compter du mois demandé,
     * celui-ci inclus.
     */
    private function aRenouveler(ContratMaintenance $contrat): bool
    {
        return $contrat->date_fin->lessThanOrEqualTo($this->mois->addMonths(2)->endOfMonth());
    }

    /**
     * Surplus horaire : part du report qui dépasse deux mois de forfait cumulés.
     *
     * En deçà du seuil (report non calculé ou contrat sortant compris), le
     * surplus vaut 0, comme les deux colonnes valorisées qui en découlent.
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
