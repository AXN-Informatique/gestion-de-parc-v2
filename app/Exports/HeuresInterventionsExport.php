<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Http\Requests\Admin\Clients\ExportHeuresInterventionsRequest;
use App\Models\Client;
use App\Models\IntervenantIntervention;
use App\Models\Intervention;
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
 * Export tableur des heures d'intervention d'un client (legacy `export_heures_client.xls.php`).
 *
 * Une ligne par compte-rendu, temps agrégés sur tous les intervenants (TempsInterventionsExport
 * détaille au contraire une ligne par intervenant). Les critères sont validés en amont
 * (ExportHeuresInterventionsRequest) ; le client vient du constructeur (paramètre de route).
 *
 * Durées en minutes entières (type stocké depuis la Phase 7, convention de PostesExport).
 * WithStrictNullComparison : une durée de 0 ne sort pas en cellule vide.
 */
class HeuresInterventionsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    use FormateLeTableur;
    use NeutraliseLesFormules;

    /**
     * @param  array{contrat_maintenance_id?: string|null, date_demande_du?: string|null, date_demande_au?: string|null, date_intervention_du?: string|null, date_intervention_au?: string|null}  $criteres
     */
    public function __construct(
        private readonly Client $client,
        private readonly array $criteres,
    ) {}

    /**
     * Comptes-rendus du client, filtrés puis triés comme le legacy (demande, puis compte-rendu),
     * avec un tri secondaire sur la clé primaire : l'export est parcouru par tranches.
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        $query = Intervention::query()
            ->select('interventions.*')
            ->join('demandes_interventions', 'demandes_interventions.id', '=', 'interventions.demande_intervention_id')
            ->where('demandes_interventions.client_id', $this->client->id)
            ->with([
                'demandeIntervention.client',
                'demandeIntervention.etat',
                'demandeIntervention.elementable',
                'contratMaintenance',
                'objetCompteRendu',
                'clientLogiciel.logiciel',
                'site',
                'intervenants',
            ]);

        $this->appliquerCriteres($query);

        return $query
            ->orderBy('demandes_interventions.numero_ticket_client')
            ->orderBy('interventions.numero_sequence')
            ->orderBy('interventions.id');
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'D:D' => self::FORMAT_DATE,
            'P:P' => self::FORMAT_ENTIER,
            'Q:Q' => self::FORMAT_ENTIER,
            'R:R' => self::FORMAT_ENTIER,
            'S:S' => self::FORMAT_ENTIER,
            'U:U' => self::FORMAT_DATE,
            'V:V' => '0',
            'W:W' => '0',
            'X:X' => self::FORMAT_DATE,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function headings(): array
    {
        return [
            'Client',
            'N° de contrat',
            'N° de demande',
            'Date de la demande',
            'Titre de la demande',
            'N° de compte-rendu',
            'Élément concerné',
            'N° affaire',
            'Objet du compte-rendu',
            "Sujet de l'intervention",
            'Installation',
            'Maintenance',
            'Formation',
            'Pièces vendues',
            "Lieu de l'intervention",
            'Temps sur site (minutes)',
            'Temps bureau (minutes)',
            'Temps trajet (minutes)',
            'Temps total (minutes)',
            'État de la demande',
            "Date de l'intervention",
            'Année',
            'Mois',
            'Envoi par mail',
        ];
    }

    /**
     * @param  Intervention  $row
     * @return array<array-key, mixed>
     */
    public function map(mixed $row): array
    {
        $demande = $row->demandeIntervention;

        return [
            $demande?->client?->raison_sociale,
            $row->contratMaintenance?->numero_contrat,
            $demande?->numero_ticket_client,
            $this->dateExcel($demande?->date_demande),
            $demande?->titre,
            $row->numero_sequence,
            $this->elementConcerne($row),
            $demande?->numero_affaire,
            $row->objetCompteRendu?->libelle,
            $this->sujet($row),
            $row->est_installation ? 'Oui' : 'Non',
            $row->est_maintenance ? 'Oui' : 'Non',
            $row->est_formation ? 'Oui' : 'Non',
            $row->pieces_vendues,
            $row->site?->nom,
            $row->intervenants->sum(fn (IntervenantIntervention $ligne): int => $ligne->duree_site_minutes),
            $row->intervenants->sum(fn (IntervenantIntervention $ligne): int => $ligne->duree_bureau_minutes),
            $row->duree_trajet_minutes,
            $row->dureeTotaleMinutes(),
            $demande?->etat?->libelle,
            $this->dateExcel($row->date_realisation),
            $row->date_realisation?->year,
            $row->date_realisation?->month,
            $this->dateExcel($row->date_envoi_mail),
        ];
    }

    /**
     * @param  Builder<Intervention>  $query
     */
    private function appliquerCriteres(Builder $query): void
    {
        $contrat = $this->criteres['contrat_maintenance_id'] ?? null;

        if ($contrat === ExportHeuresInterventionsRequest::HORS_CONTRAT) {
            $query->whereNull('interventions.contrat_maintenance_id');
        } elseif (filled($contrat)) {
            $query->where('interventions.contrat_maintenance_id', $contrat);
        }

        $query
            ->unless(empty($this->criteres['date_demande_du']), fn (Builder $query) => $query
                ->where('demandes_interventions.date_demande', '>=', $this->jourDuCritere('date_demande_du')))
            ->unless(empty($this->criteres['date_demande_au']), fn (Builder $query) => $query
                ->where('demandes_interventions.date_demande', '<=', $this->jourDuCritere('date_demande_au')))
            ->unless(empty($this->criteres['date_intervention_du']), fn (Builder $query) => $query
                ->where('interventions.date_realisation', '>=', $this->jourDuCritere('date_intervention_du')))
            ->unless(empty($this->criteres['date_intervention_au']), fn (Builder $query) => $query
                ->where('interventions.date_realisation', '<=', $this->jourDuCritere('date_intervention_au')));
    }

    /**
     * Élément du parc concerné par la demande. La relation polymorphique `elementable` remplace
     * la cascade de `IF` legacy (poste, imprimante, réseau, puis « Parc général ») et couvre les
     * éléments télécom.
     */
    private function elementConcerne(Intervention $intervention): string
    {
        $element = $intervention->demandeIntervention?->elementable;

        return $element?->nom ?? $element?->libelle ?? 'Parc général';
    }

    /**
     * Sujet du compte-rendu, suffixé du logiciel concerné s'il y en a un (règle legacy).
     */
    private function sujet(Intervention $intervention): ?string
    {
        $logiciel = $intervention->clientLogiciel?->logiciel?->nom;

        if ($logiciel === null) {
            return $intervention->sujet;
        }

        return $intervention->sujet.' : '.$logiciel;
    }

    /**
     * Critère de date ramené au jour (`Y-m-d`) : comparé tel quel à une colonne DATE,
     * sans `whereDate()` qui envelopperait la colonne dans DATE() et neutraliserait son index.
     */
    private function jourDuCritere(string $critere): string
    {
        return CarbonImmutable::parse($this->criteres[$critere])->toDateString();
    }
}
