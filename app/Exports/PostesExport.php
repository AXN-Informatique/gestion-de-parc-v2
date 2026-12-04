<?php

declare(strict_types=1);

namespace App\Exports;

use App\Exports\Concerns\FormateLeTableur;
use App\Exports\Concerns\NeutraliseLesFormules;
use App\Http\Listings\Clients\PostesListing;
use App\Http\Listings\EspaceClient\PostesListing as PostesListingEspaceClient;
use App\Models\Intervention;
use App\Models\Poste;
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
 * Export tableur des postes d'un client (legacy `clt_poste_extraction_csv.php`).
 *
 * Le legacy recevait la requête SQL complète en POST (injection SQL). Ici l'export réutilise le
 * PostesListing de l'écran (mêmes filtres, tri et scope client) : le fichier contient les lignes
 * affichées. Colonnes d'immobilisation comptable non reprises (hors périmètre depuis la Phase 3).
 * La colonne « Actif » disparaît : les postes archivés ne sont plus exportés.
 *
 * WithStrictNullComparison : un compteur à 0 ne sort pas en cellule vide.
 * NeutraliseLesFormules : un nom ou une note commençant par « = » ne devient pas une formule.
 */
class PostesExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    use FormateLeTableur;
    use NeutraliseLesFormules;

    private const string SEPARATEUR = ' | ';

    /**
     * Listing de l'écran d'où part l'export : back-office (App\Http\Listings\Clients\PostesListing)
     * ou portail client (App\Http\Listings\EspaceClient\PostesListing), scopés sur un client.
     * L'union garantit un listing de postes (`map()` type ses lignes en `Poste`).
     */
    public function __construct(private readonly PostesListing|PostesListingEspaceClient $listing) {}

    /**
     * Requête filtrée de l'écran, complétée des relations des colonnes agrégées. Parcours par
     * tranches : tri secondaire sur la clé primaire (le tri `nom` n'est pas unique).
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        /** @var Builder<Poste> $query */
        $query = $this->listing->applySearchAndSort($this->listing->buildQuery());

        return $query
            ->with([
                // Relations des colonnes simples : déclarées ici, pas seulement dans le listing,
                // car les deux listings (back-office, portail) n'en chargent pas les mêmes.
                'modelePoste.marque',
                'modelePoste.typePoste',
                'service',
                'processeur',
                'os',
                'site',
                'utilisateurs',
                // Imprimantes rattachées, archivées comprises : le parc réel du
                // poste ne change pas parce qu'une imprimante a été archivée
                // (RT-4d, même règle que la fiche poste).
                'imprimantes' => fn ($query) => $query->withTrashed(),
                // Licences rattachées, archivées comprises : même règle RT-4d
                // qu'imprimantes ci-dessus (une licence archivée reste installée).
                'logiciels' => fn ($query) => $query->withTrashed(),
                'logiciels.logiciel',
                'demandesInterventions.interventions.intervenants',
            ])
            ->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A:A' => self::FORMAT_DATE,
            'F:F' => self::FORMAT_ENTIER,
            'G:G' => self::FORMAT_ENTIER,
            'I:I' => self::FORMAT_ENTIER,
            'L:L' => self::FORMAT_ENTIER,
            'M:M' => self::FORMAT_ENTIER,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public function headings(): array
    {
        return [
            "Date d'achat",
            'Nom du poste',
            'Marque',
            'Type',
            'Service',
            "Nb demandes d'intervention",
            'Temps total interventions (minutes)',
            'N° série',
            'Durée de garantie (mois)',
            'Processeur',
            'Fréquence',
            'Disque dur (Go)',
            'Mémoire (Mo)',
            'OS',
            'Logiciels installés',
            'Imprimantes',
            'Site',
            'Utilisateurs',
            'Notes',
        ];
    }

    /**
     * @param  Poste  $row
     * @return array<array-key, mixed>
     */
    public function map(mixed $row): array
    {
        return [
            $this->dateExcel($row->date_achat),
            $row->nom,
            $row->modelePoste?->marque?->libelle,
            $row->modelePoste?->typePoste?->libelle,
            $row->service?->nom,
            $row->demandesInterventions->count(),
            $this->tempsTotalInterventionsMinutes($row),
            $row->numero_serie,
            $row->duree_garantie_mois,
            $row->processeur?->nom,
            $row->frequence_processeur,
            $row->capacite_disque_dur_go,
            $row->capacite_memoire_mo,
            $row->os?->libelle,
            $row->logiciels
                ->map(fn ($clientLogiciel): ?string => $clientLogiciel->logiciel?->nom)
                ->filter()
                ->implode(self::SEPARATEUR),
            $row->imprimantes->pluck('nom')->filter()->implode(self::SEPARATEUR),
            $row->site?->nom,
            $row->utilisateurs
                ->map(fn ($utilisateur): string => $utilisateur->nomComplet())
                ->filter()
                ->implode(self::SEPARATEUR),
            // Cast `encrypted` : le déchiffrement est fait par Eloquent à la lecture.
            $row->notes,
        ];
    }

    /**
     * Somme des durées de toutes les interventions du poste (legacy « Temps global des
     * interventions »), recalculée par Intervention::dureeTotaleMinutes().
     */
    private function tempsTotalInterventionsMinutes(Poste $poste): int
    {
        return (int) $poste->demandesInterventions
            ->flatMap(fn ($demande) => $demande->interventions)
            ->sum(fn (Intervention $intervention): int => $intervention->dureeTotaleMinutes());
    }
}
