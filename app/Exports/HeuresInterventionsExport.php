<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\NeutraliseLesFormules;
use App\Http\Requests\Admin\Clients\ExportHeuresInterventionsRequest;
use App\Models\Client;
use App\Models\IntervenantIntervention;
use App\Models\Intervention;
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
 * Export tableur des heures d'intervention d'un client (legacy
 * `export_heures_client.xls.php`, qui produisait une table HTML servie en
 * `application/vnd.ms-excel`).
 *
 * Une ligne par compte-rendu d'intervention, avec les temps agrégés sur tous les
 * intervenants qui y ont saisi du temps — c'est la différence de fond avec
 * l'export global TempsInterventionsExport, qui détaille au contraire une ligne
 * par intervenant.
 *
 * Les critères reçus ne servent jamais à construire du SQL : ils sont validés en
 * amont (ExportHeuresInterventionsRequest) et appliqués par le query builder. Le
 * scope client n'est pas un critère mais une contrainte du constructeur : il
 * vient du paramètre de route, comme sur tous les écrans clients.
 *
 * Les durées sortent en minutes entières, pas en `HH:MM:SS` : c'est le type
 * réellement stocké depuis la Phase 7 (le legacy accumulait des colonnes TIME,
 * qu'il additionnait d'ailleurs faux dans son bloc de totaux), et c'est déjà la
 * convention de PostesExport.
 *
 * WithStrictNullComparison : sans lui, une durée de 0 sortirait en cellule vide
 * au lieu de 0.
 */
class HeuresInterventionsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    use NeutraliseLesFormules;

    /**
     * @param  array{contrat_maintenance_id?: string|null, date_demande_du?: string|null, date_demande_au?: string|null, date_intervention_du?: string|null, date_intervention_au?: string|null}  $criteres
     */
    public function __construct(
        private readonly Client $client,
        private readonly array $criteres,
    ) {}

    /**
     * Comptes-rendus du client, filtrés puis triés comme le legacy (numéro de
     * demande, puis numéro de compte-rendu dans la demande), avec un tri
     * secondaire sur la clé primaire : l'export est parcouru par tranches, un
     * tri non unique y dupliquerait ou omettrait des lignes.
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
            $demande?->date_demande?->format('d/m/Y'),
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
            $row->date_realisation?->format('d/m/Y'),
            $row->date_realisation?->format('Y'),
            $row->date_realisation?->format('m'),
            $row->date_envoi_mail?->format('d/m/Y'),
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
                ->whereDate('demandes_interventions.date_demande', '>=', $this->criteres['date_demande_du']))
            ->unless(empty($this->criteres['date_demande_au']), fn (Builder $query) => $query
                ->whereDate('demandes_interventions.date_demande', '<=', $this->criteres['date_demande_au']))
            ->unless(empty($this->criteres['date_intervention_du']), fn (Builder $query) => $query
                ->whereDate('interventions.date_realisation', '>=', $this->criteres['date_intervention_du']))
            ->unless(empty($this->criteres['date_intervention_au']), fn (Builder $query) => $query
                ->whereDate('interventions.date_realisation', '<=', $this->criteres['date_intervention_au']));
    }

    /**
     * Élément du parc concerné par la demande.
     *
     * Le legacy évaluait une cascade de `IF` SQL sur trois FK (poste, puis
     * imprimante, puis élément réseau) avant de retomber sur « Parc général ».
     * La relation polymorphique `elementable` rend cette cascade inutile et
     * couvre au passage les éléments télécom, que le legacy oubliait.
     */
    private function elementConcerne(Intervention $intervention): string
    {
        $element = $intervention->demandeIntervention?->elementable;

        return $element?->nom ?? $element?->libelle ?? 'Parc général';
    }

    /**
     * Sujet du compte-rendu, suffixé du logiciel concerné quand le
     * compte-rendu en désigne un (règle reprise telle quelle du legacy).
     */
    private function sujet(Intervention $intervention): ?string
    {
        $logiciel = $intervention->clientLogiciel?->logiciel?->nom;

        if ($logiciel === null) {
            return $intervention->sujet;
        }

        return $intervention->sujet.' : '.$logiciel;
    }
}
