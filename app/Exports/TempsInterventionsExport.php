<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\IntervenantIntervention;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur des temps d'intervention, tous clients confondus (legacy
 * `export_temps_csv.php`, qui produisait une table HTML servie en
 * `application/vnd.ms-excel` malgré son nom).
 *
 * Une ligne par intervenant et par compte-rendu : les temps ne sont pas agrégés,
 * contrairement à HeuresInterventionsExport. Le temps de trajet, lui, appartient
 * au compte-rendu et non à l'intervenant : il donne lieu à une ligne « Trajet »
 * supplémentaire, émise une seule fois par compte-rendu, pour qu'une somme faite
 * dans le tableur ne le compte pas autant de fois qu'il y a d'intervenants.
 *
 * Aucun critère : comme le legacy, l'export porte sur tout l'historique.
 *
 * Écart assumé sur le périmètre des lignes : le legacy joignait la table des
 * intervenants en INNER JOIN, ce qui écartait les saisies de temps sans
 * intervenant identifié. Ici la ligne est conservée avec un intervenant vide —
 * `intervenants_interventions.intervenant_id` est à NULL sur toutes les lignes
 * reprises du legacy (le personnel AXN n'est importé dans `users` par aucune
 * phase), un INNER JOIN produirait donc aujourd'hui un fichier vide.
 *
 * Pas de ShouldAutoSize ici, contrairement aux exports d'un seul client : le
 * calcul de largeur des colonnes relit chaque cellule du fichier, ce qui est
 * hors de portée sur la volumétrie de cet export (plus de 60 000 lignes sur les
 * données reprises). Les colonnes sortent à leur largeur par défaut.
 */
class TempsInterventionsExport extends DefaultValueBinder implements FromQuery, WithCustomChunkSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    use NeutraliseLesFormules;

    /**
     * Tranches de 5 000 lignes plutôt que les 1 000 par défaut : chaque tranche
     * rejoue la requête triée avec un OFFSET, d'où un coût fixe par tranche qui
     * dominait la durée de l'export (≈ 0,45 s × 58 tranches sur les temps).
     */
    public function chunkSize(): int
    {
        return 5000;
    }

    private const string LIBELLE_TRAJET = 'Trajet';

    /**
     * Lignes de saisie de temps, triées comme le legacy (client, contrat,
     * numéro d'intervention, date), avec un tri secondaire sur la clé primaire :
     * l'export est parcouru par tranches, un tri non unique y dupliquerait ou
     * omettrait des lignes.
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
            $intervention?->date_realisation?->format('d/m/Y'),
            $intervention?->date_realisation?->format('m-Y'),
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
     * La ligne « Trajet » n'est émise qu'une fois par compte-rendu, sur sa
     * première ligne de saisie de temps.
     *
     * Le legacy s'en remettait à une variable conservée d'une itération à
     * l'autre ; la comparaison porte ici sur la plus petite clé primaire des
     * lignes du compte-rendu, ce qui reste juste quelles que soient les tranches
     * dans lesquelles la bibliothèque parcourt la requête.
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
