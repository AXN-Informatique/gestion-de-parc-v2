<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\IntervenantIntervention;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur des temps d'intervention, tous clients confondus (legacy `export_temps_csv.php`).
 *
 * Une ligne par intervenant et par compte-rendu (non agrégé, contrairement à
 * HeuresInterventionsExport). Le temps de trajet appartient au compte-rendu : ligne « Trajet »
 * émise une seule fois par compte-rendu, pour qu'une somme tableur ne le compte pas plusieurs fois.
 *
 * Aucun critère, comme le legacy. Écart : les saisies sans intervenant sont conservées (le legacy
 * les écartait en INNER JOIN), car `intervenants_interventions.intervenant_id` était à NULL partout.
 *
 * Pas de ShouldAutoSize : le calcul de largeur est hors de portée pour plus de 60 000 lignes.
 */
class TempsInterventionsExport extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithCustomChunkSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    use FormateLeTableur;
    use NeutraliseLesFormules;

    /**
     * Tranches de 5 000 lignes plutôt que 1 000 : chaque tranche rejoue la requête triée avec un
     * OFFSET, coût fixe qui dominait la durée de l'export.
     */
    public function chunkSize(): int
    {
        return 5000;
    }

    private const string LIBELLE_TRAJET = 'Trajet';

    /**
     * Lignes de saisie de temps, triées comme le legacy (client, contrat, numéro d'intervention,
     * date), avec tri secondaire sur la clé primaire (parcours par tranches).
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        return IntervenantIntervention::query()
            ->select('intervenants_interventions.*')
            ->join('interventions', 'interventions.id', '=', 'intervenants_interventions.intervention_id')
            ->join('demandes_interventions', 'demandes_interventions.id', '=', 'interventions.demande_intervention_id')
            ->join('clients', 'clients.id', '=', 'demandes_interventions.client_id')
            ->leftJoin('contrats_maintenance', 'contrats_maintenance.id', '=', 'interventions.contrat_maintenance_id')
            ->with([
                'intervenant',
                'intervention.intervenants',
                'intervention.contratMaintenance',
                'intervention.demandeIntervention.client',
            ])
            ->orderBy('clients.raison_sociale')
            ->orderBy('contrats_maintenance.numero_contrat')
            ->orderBy('demandes_interventions.numero_ticket_client')
            ->orderBy('interventions.numero_sequence')
            ->orderBy('interventions.date_realisation')
            ->orderBy('intervenants_interventions.id');
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A:A' => self::FORMAT_DATE,
            'B:B' => self::FORMAT_MOIS,
            'G:G' => self::FORMAT_ENTIER,
            'H:H' => self::FORMAT_ENTIER,
            'I:I' => self::FORMAT_ENTIER,
            'J:J' => self::FORMAT_ENTIER,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function headings(): array
    {
        return [
            "Date de l'intervention",
            'Mois',
            'N° de contrat',
            "N° d'intervention",
            'Client',
            'Intervenant',
            'Temps sur site (minutes)',
            'Temps bureau (minutes)',
            'Temps trajet (minutes)',
            'Temps total (minutes)',
        ];
    }

    /**
     * @param  IntervenantIntervention  $row
     * @return array<int, array<array-key, mixed>>
     */
    public function map(mixed $row): array
    {
        $intervention = $row->intervention;
        $demande = $intervention?->demandeIntervention;

        $entete = [
            $this->dateExcel($intervention?->date_realisation),
            $this->dateExcel($intervention?->date_realisation?->startOfMonth()),
            $intervention?->contratMaintenance?->numero_contrat,
            $demande?->numero_ticket_client.'-'.$intervention?->numero_sequence,
            $demande?->client?->raison_sociale,
        ];

        $lignes = [
            [
                ...$entete,
                $row->intervenant?->name,
                $row->duree_site_minutes,
                $row->duree_bureau_minutes,
                $intervention?->duree_trajet_minutes,
                $row->dureeMinutes(),
            ],
        ];

        if ($this->doitEmettreLigneTrajet($row)) {
            $lignes[] = [
                ...$entete,
                self::LIBELLE_TRAJET,
                null,
                null,
                null,
                $intervention?->duree_trajet_minutes,
            ];
        }

        return $lignes;
    }

    /**
     * La ligne « Trajet » n'est émise qu'une fois par compte-rendu, sur sa première ligne de
     * saisie : comparaison sur la plus petite clé primaire, juste quelle que soit la tranche.
     */
    private function doitEmettreLigneTrajet(IntervenantIntervention $ligne): bool
    {
        $intervention = $ligne->intervention;

        if ($intervention === null || $intervention->duree_trajet_minutes === 0) {
            return false;
        }

        return $ligne->id === $intervention->intervenants->min('id');
    }
}
