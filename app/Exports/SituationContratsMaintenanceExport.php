<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\ContratMaintenance;
use App\Models\HistoriqueSoldeContratMaintenance;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur de la situation de tous les contrats de maintenance à la date
 * du jour (legacy `suivi_cm_a_la_date_du_jour.php`, qui produisait une table
 * HTML servie en `application/vnd.ms-excel`).
 *
 * Une ligne par contrat, hors contrat « hors CM » (`ContratMaintenance::ID_HORS_CM`,
 * exclu explicitement par le legacy : `WHERE id_cm <> 1`).
 *
 * **Deux écarts de fond, assumés, par rapport au legacy :**
 *
 * 1. *Aucun calcul de solde n'est refait ici.* Le legacy embarquait son propre
 *    moteur de solde, ad hoc et divergent de `inc/fonctions_calcul_synthese.php`
 *    (trois sous-requêtes par contrat, repartant de `2007-08-01` et de `NOW()`).
 *    La version Laravel n'a qu'un seul moteur,
 *    App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance, qui
 *    n'est déclenché que par un recalcul explicite : cet export se contente de
 *    **lire** l'historique déjà persisté. Générer l'export n'écrit donc rien.
 * 2. *Aucune formule vivante.* Le legacy écrivait `=SI(AUJOURDHUI()<…)` dans
 *    quatre colonnes, ce qui faisait varier le contenu du fichier à chaque
 *    ouverture selon l'horloge du poste qui l'ouvrait. Tout est calculé ici en
 *    PHP à la génération, et NeutraliseLesFormules garantit qu'aucune donnée
 *    saisie ne redevient une formule (injection de formule).
 *
 * Le `*24` des formules legacy (`quantite*24`) n'est pas une règle métier : il
 * convertit en heures une valeur TIME sérialisée par Excel en fraction de jour.
 * La règle réelle est « quota en heures tant que le contrat court, 0 sinon ».
 *
 * **Attention au prix employé** : le montant mensuel repose sur `prix_forfait`,
 * pas sur `prix_unitaire_ht` malgré son nom. Le champ que le formulaire legacy
 * intitule « Prix unitaire » est la colonne `t90_contrat_maintenance.prix`, que
 * `php artisan contrats-maintenance:import` verse dans `prix_forfait` ; c'est
 * bien elle que la formule de montant mensuel du legacy multiplie par le quota.
 * `prix_unitaire_ht` reçoit la colonne legacy `unite`, que le formulaire
 * n'expose pas et qui n'est renseignée que sur 71 contrats sur 903.
 *
 * WithStrictNullComparison : sans lui, un quota ou un montant à 0 sortirait en
 * cellule vide, ce qui se confondrait avec le « solde indisponible » (null).
 */
class SituationContratsMaintenanceExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    use NeutraliseLesFormules;

    /**
     * Attribut ajouté à la volée par la requête : report de fin de mois de la
     * dernière ligne d'historique déjà calculée à la date du jour.
     */
    private const string COLONNE_SOLDE = 'solde_actuel_minutes';

    private readonly CarbonImmutable $aujourdhui;

    public function __construct(?CarbonImmutable $aujourdhui = null)
    {
        $this->aujourdhui = $aujourdhui ?? CarbonImmutable::today();
    }

    /**
     * Tous les contrats sauf « hors CM », triés par raison sociale puis numéro
     * de contrat, avec un tri secondaire sur la clé primaire : l'export est
     * parcouru par tranches, un tri non unique y dupliquerait ou omettrait des
     * lignes.
     *
     * Le solde est ramené par sous-requête corrélée plutôt que par une relation
     * chargée puis filtrée en PHP : une seule requête, et la ligne retenue est
     * bien la plus récente déjà calculée à la date du jour — pas forcément le
     * mois en cours, un contrat pouvant n'avoir pas été recalculé depuis
     * longtemps. Un contrat sans aucun historique ressort à `null`, ce qui est
     * volontairement distinct d'un solde de 0 minute.
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        return ContratMaintenance::query()
            ->select('contrats_maintenance.*')
            ->addSelect([
                self::COLONNE_SOLDE => HistoriqueSoldeContratMaintenance::query()
                    ->select('a_reporter_minutes')
                    ->whereColumn('historiques_solde_contrat_maintenance.contrat_maintenance_id', 'contrats_maintenance.id')
                    ->whereDate('historiques_solde_contrat_maintenance.mois', '<=', $this->aujourdhui->toDateString())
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
            $row->date_debut->format('d/m/Y'),
            $row->date_fin->format('d/m/Y'),
            $row->periodicite?->libelle,
            $row->paiement?->libelle,
            $quotaHeures,
            round($quotaHeures * (float) ($row->prix_forfait ?? 0), 2),
            $this->soldeActuel($row),
            $termine ? 'Terminé' : null,
        ];
    }

    /**
     * Un contrat dont la date de fin est passée ne porte plus ni quota ni
     * montant mensuel.
     *
     * Écart d'un jour assumé avec le legacy, qui testait `AUJOURDHUI() < date_fin`
     * et considérait donc un contrat comme terminé **le jour même** de sa date
     * de fin. Le dernier jour d'un contrat fait partie du contrat.
     */
    private function estTermine(ContratMaintenance $contrat): bool
    {
        return $contrat->date_fin->lessThan($this->aujourdhui);
    }

    /**
     * Solde du contrat tel que déjà persisté, en heures et minutes lisibles.
     *
     * `null` (cellule vide) quand aucune ligne d'historique n'a encore été
     * calculée pour ce contrat : ce n'est pas un solde de 0, c'est une absence
     * de calcul, et les deux ne doivent pas se confondre dans le fichier.
     */
    private function soldeActuel(ContratMaintenance $contrat): ?string
    {
        $minutes = $contrat->getAttribute(self::COLONNE_SOLDE);

        return $minutes === null ? null : duree_heures_minutes((int) $minutes);
    }
}
