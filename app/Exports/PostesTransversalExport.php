<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\Poste;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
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
 * Export tableur de tous les postes, tous clients confondus (legacy `export_postes_csv.php`).
 *
 * Reporting interne AXN : ancienneté du parc, compatibilité Windows 11 et contrats de maintenance
 * en cours du client. Aucun critère, postes archivés compris.
 *
 * Écarts avec le legacy :
 *  - la vue `v90_client_contrats_en_cours` est recalculée en PHP sur `Client::contratsMaintenance()`
 *    filtrée à la date du jour ;
 *  - `poste_actif` / `client.actif` se lisent sur `deleted_at` ;
 *  - `NeutraliseLesFormules` remplace l'apostrophe préfixée contre les raisons sociales en « = » ;
 *  - « COMPATIBLE W11* » perd son astérisque (note de bas de page inexistante) ;
 *  - les en-têtes suivent l'unité stockée : mémoire en Mo (`capacite_memoire_mo`), garantie en
 *    mois (`duree_garantie_mois`).
 *
 * Les relations sont chargées avec `withTrashed()` : un élément archivé ne vide pas la cellule
 * (RT-4d, comme la fiche poste).
 *
 * Pas de ShouldAutoSize (le calcul de largeur est hors de portée pour près de 7 000 postes).
 */
class PostesTransversalExport extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithCustomChunkSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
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

    private const string SEPARATEUR = ' | ';

    private const int JOURS_PAR_AN = 365;

    /**
     * Date d'observation injectable pour garder l'ancienneté et les contrats en cours déterministes en test.
     */
    public function __construct(private readonly ?CarbonImmutable $aujourdhui = null) {}

    /**
     * Tous les postes, archivés compris, triés comme le legacy : raison sociale du client, postes
     * actifs avant archivés, date d'achat. Tri secondaire sur la clé primaire (parcours par tranches).
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        $aujourdhui = $this->aujourdhui();

        $avecArchives = fn ($query) => $query->withTrashed();

        return Poste::withTrashed()
            ->select('postes.*')
            ->join('clients', 'clients.id', '=', 'postes.client_id')
            ->with([
                'client' => $avecArchives,
                'client.contratsMaintenance' => fn ($query) => $query
                    ->where('date_debut', '<=', $aujourdhui->toDateString())
                    ->where('date_fin', '>=', $aujourdhui->toDateString())
                    ->orderBy('date_debut')
                    ->orderBy('date_fin')
                    ->orderBy('id'),
                'site' => $avecArchives,
                'service' => $avecArchives,
                'os' => $avecArchives,
                'typeMemoire' => $avecArchives,
                'processeur' => $avecArchives,
                'modelePoste' => $avecArchives,
                'modelePoste.marque' => $avecArchives,
                'modelePoste.typePoste' => $avecArchives,
            ])
            ->orderBy('clients.raison_sociale')
            ->orderByRaw('postes.deleted_at is null desc')
            ->orderBy('postes.date_achat')
            ->orderBy('postes.id');
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A:A' => '0',
            'B:B' => '0',
            'G:G' => self::FORMAT_DATE,
            'H:H' => self::FORMAT_DATE,
            'P:P' => self::FORMAT_DATE,
            'Q:Q' => self::FORMAT_ENTIER,
            'R:R' => self::FORMAT_DECIMAL,
            'S:S' => self::FORMAT_DECIMAL,
            'Y:Y' => self::FORMAT_ENTIER,
            'AF:AF' => self::FORMAT_ENTIER,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function headings(): array
    {
        return [
            'Id poste',
            'Id client',
            'Poste actif',
            'Client actif',
            'Contrat(s) en cours',
            'Contrat(s) en cours (intitulé)',
            'Contrat(s) en cours (date de début)',
            'Contrat(s) en cours (date de fin)',
            'Client',
            'Client : prospect',
            'Client : adresse',
            'Client : code postal',
            'Client : ville',
            'Client : mail général',
            'Nom du poste',
            "Date d'achat",
            'Ancienneté en jours',
            'Ancienneté en mois',
            'Ancienneté en années',
            'Marque',
            'Type de poste',
            "Système d'exploitation",
            'Modèle',
            'N° série',
            'Mémoire (Mo)',
            'Mémoire : type',
            'Processeur',
            'Processeur : fréquence',
            'Processeur : OK pour W11',
            'Site',
            'Service',
            'Garantie (mois)',
        ];
    }

    /**
     * @param  Poste  $row
     * @return array<array-key, mixed>
     */
    public function map(mixed $row): array
    {
        $client = $row->client;
        $contrats = $client?->contratsMaintenance ?? new Collection;
        $jours = $this->ancienneteEnJours($row);

        return [
            $row->id,
            $row->client_id,
            $row->deleted_at === null ? 'ACTIF' : 'INACTIF',
            $client?->deleted_at === null ? 'CLIENT ACTIF' : 'CLIENT INACTIF',
            $this->concatene($contrats->pluck('numero_contrat')),
            $this->concatene($contrats->pluck('intitule')),
            $this->dateExcel($contrats->sortBy('date_debut')->first()?->date_debut),
            $this->dateExcel($contrats->sortByDesc('date_fin')->first()?->date_fin),
            $client?->raison_sociale,
            $client?->code_prospect,
            $client?->adresse,
            $client?->code_postal,
            $client?->ville,
            $client?->email,
            $row->nom,
            $this->dateExcel($row->date_achat),
            $jours,
            $jours === null ? null : round($jours / (self::JOURS_PAR_AN / 12), 2),
            $jours === null ? null : round($jours / self::JOURS_PAR_AN, 2),
            $row->modelePoste?->marque?->libelle,
            $row->modelePoste?->typePoste?->libelle,
            $row->os?->libelle,
            $row->modelePoste?->modele,
            $row->numero_serie,
            $row->capacite_memoire_mo,
            $row->typeMemoire?->libelle,
            $row->processeur?->nom,
            $row->frequence_processeur,
            $this->compatibiliteWindows11($row),
            $row->site?->nom,
            $row->service?->nom,
            $row->duree_garantie_mois,
        ];
    }

    private function aujourdhui(): CarbonImmutable
    {
        return $this->aujourdhui ?? CarbonImmutable::today();
    }

    /**
     * Ancienneté du poste en jours entiers (legacy `TO_DAYS(CURDATE()) - TO_DAYS(date_achat)`).
     * Vide, pas 0, sans date d'achat : une fiche incomplète n'est pas un poste neuf.
     */
    private function ancienneteEnJours(Poste $poste): ?int
    {
        if ($poste->date_achat === null) {
            return null;
        }

        return (int) $poste->date_achat->startOfDay()->diffInDays($this->aujourdhui());
    }

    /**
     * Compatibilité Windows 11 du processeur : compatible, non compatible, ou vide quand le
     * poste n'a pas de processeur renseigné (on ne peut pas se prononcer).
     */
    private function compatibiliteWindows11(Poste $poste): ?string
    {
        $compatible = $poste->processeur?->compatible_windows_11;

        return match ($compatible) {
            true => 'COMPATIBLE W11',
            false => 'NON COMPATIBLE W11',
            default => null,
        };
    }

    /**
     * @param  Collection<int, string|null>  $valeurs
     */
    private function concatene(Collection $valeurs): ?string
    {
        $concatenation = $valeurs->filter()->implode(self::SEPARATEUR);

        return $concatenation === '' ? null : $concatenation;
    }
}
