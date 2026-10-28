<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\NeutraliseLesFormules;
use App\Models\Poste;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomChunkSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur de l'intégralité des postes, tous clients confondus (legacy
 * `export_postes_csv.php`, qui produisait une table HTML servie en
 * `application/vnd.ms-excel`).
 *
 * Reporting interne AXN : ancienneté du parc, compatibilité Windows 11 et
 * contrats de maintenance en cours du client sur une même ligne. Aucun critère,
 * comme le legacy — l'export porte sur tout le parc, postes archivés compris.
 *
 * Écarts assumés par rapport au legacy :
 *
 *  - La vue SQL `v90_client_contrats_en_cours` n'est pas reprise : aucune vue
 *    n'existe dans ce projet. Son agrégat (numéros et intitulés concaténés,
 *    `MIN(date_debut)`, `MAX(date_fin)` des contrats dont la date du jour tombe
 *    dans la période) est recalculé ici en PHP sur la relation
 *    `Client::contratsMaintenance()` filtrée à la date du jour.
 *  - `poste_actif` / `client.actif` ont disparu avec le chantier d'archivage :
 *    « ACTIF » / « CLIENT ACTIF » se lisent désormais sur `deleted_at`.
 *  - La parade legacy contre l'interprétation d'une raison sociale commençant
 *    par « = » (apostrophe préfixée en SQL) est remplacée par
 *    `NeutraliseLesFormules`, qui couvre toutes les colonnes et pas seulement
 *    celle-là.
 *  - Le libellé « COMPATIBLE W11* » perd son astérisque : elle renvoyait à une
 *    note de bas de page qui n'existait nulle part.
 *  - Deux en-têtes suivent l'unité réellement stockée et non le libellé legacy :
 *    la mémoire est en Mo (`capacite_memoire_mo`, le legacy affichait
 *    « Mémoire en Go » sur une colonne qui ne l'était pas) et la garantie en
 *    mois (`duree_garantie_mois`).
 *
 * Les relations sont chargées avec leurs enregistrements archivés
 * (`withTrashed()`) : un site, un service, un modèle ou un processeur archivé
 * après coup ne doit pas vider la cellule d'un poste qui le porte toujours
 * (RT-4d, même règle que la fiche poste).
 *
 * Pas de ShouldAutoSize, comme TempsInterventionsExport : le calcul de largeur
 * relit chaque cellule du fichier, hors de portée sur la volumétrie de cet
 * export (près de 7 000 postes sur les données reprises).
 */
class PostesTransversalExport extends DefaultValueBinder implements FromQuery, WithCustomChunkSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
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

    private const string SEPARATEUR = ' | ';

    private const int JOURS_PAR_AN = 365;

    /**
     * La date d'observation est injectable pour que l'ancienneté et la sélection
     * des contrats en cours restent déterministes en test.
     */
    public function __construct(private readonly ?CarbonImmutable $aujourdhui = null) {}

    /**
     * Tous les postes, archivés compris, triés comme le legacy : raison sociale
     * du client, puis postes actifs avant postes archivés, puis date d'achat.
     *
     * L'export est parcouru par tranches (LIMIT/OFFSET) : un tri secondaire sur
     * la clé primaire est indispensable, faute de quoi des lignes à tri identique
     * pourraient être dupliquées ou omises entre deux tranches.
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
                    ->whereDate('date_debut', '<=', $aujourdhui)
                    ->whereDate('date_fin', '>=', $aujourdhui)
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
            $contrats->sortBy('date_debut')->first()?->date_debut?->format('d/m/Y'),
            $contrats->sortByDesc('date_fin')->first()?->date_fin?->format('d/m/Y'),
            $client?->raison_sociale,
            $client?->code_prospect,
            $client?->adresse,
            $client?->code_postal,
            $client?->ville,
            $client?->email,
            $row->nom,
            $row->date_achat?->format('d/m/Y'),
            $jours,
            $this->nombreFrancais($jours === null ? null : $jours / (self::JOURS_PAR_AN / 12)),
            $this->nombreFrancais($jours === null ? null : $jours / self::JOURS_PAR_AN),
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
     * Ancienneté du poste en jours entiers (legacy
     * `TO_DAYS(CURDATE()) - TO_DAYS(date_achat)`).
     *
     * Vide, et surtout pas 0, quand la date d'achat n'est pas renseignée : une
     * fiche incomplète est un état normal du parc, ce n'est pas un poste neuf.
     */
    private function ancienneteEnJours(Poste $poste): ?int
    {
        if ($poste->date_achat === null) {
            return null;
        }

        return (int) $poste->date_achat->startOfDay()->diffInDays($this->aujourdhui());
    }

    /**
     * Nombre à 2 décimales avec la virgule décimale française, comme le
     * `REPLACE(FORMAT(...), '.', ',')` du legacy — sans séparateur de milliers,
     * qui rendrait la valeur illisible par le tableur.
     */
    private function nombreFrancais(?float $valeur): ?string
    {
        return $valeur === null ? null : number_format($valeur, 2, ',', '');
    }

    /**
     * Compatibilité Windows 11 du processeur du poste.
     *
     * Trois cas, comme le legacy : compatible, non compatible, ou vide. Le vide
     * ne vient plus d'un `compatible_windows_11` à NULL (la colonne est
     * désormais NOT NULL avec défaut `false`) mais d'un poste sans processeur
     * renseigné — même signification : on ne peut pas se prononcer.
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
