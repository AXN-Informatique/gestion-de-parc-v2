<?php

declare(strict_types=1);

namespace App\Exports;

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
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\DefaultValueBinder;

/**
 * Export tableur des postes d'un client (legacy `clt_poste_extraction_csv.php`).
 *
 * Le legacy recevait la requête SQL **complète** en POST depuis le navigateur
 * (`mysql_query(stripslashes($_POST["query"]))`) : injection SQL totale, faille
 * listée dans la synthèse d'analyse métier legacy. Ici aucune requête n'est
 * reçue ni assemblée à partir d'une entrée utilisateur : l'export réutilise
 * strictement le PostesListing de l'écran de liste (mêmes filtres Eloquent, même
 * tri, même scope client), de sorte que le fichier produit contient exactement
 * les lignes affichées à l'écran au moment du clic.
 *
 * Les colonnes d'immobilisation comptable du CSV legacy ne sont pas reprises :
 * ce suivi est hors périmètre depuis la Phase 3 (voir le docblock de Poste).
 *
 * La colonne « Actif » du CSV legacy disparaît avec l'indicateur `actif` : la
 * dépréciation d'un poste passe désormais par l'archivage, et les postes archivés
 * ne font plus partie de la liste exportée — la colonne aurait valu « Oui » sur
 * toutes les lignes.
 *
 * WithStrictNullComparison est indispensable ici : sans lui, la bibliothèque
 * traite 0 comme une cellule vide, et un poste sans demande d'intervention
 * ressortirait avec des compteurs vides au lieu de 0.
 *
 * NeutraliseLesFormules : un nom de poste, une note ou un nom d'utilisateur
 * commençant par « = » ne doit pas devenir une formule à l'ouverture du fichier
 * (cf. le concern).
 */
class PostesExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison
{
    use NeutraliseLesFormules;

    private const string SEPARATEUR = ' | ';

    /**
     * Le listing accepté est celui de l'écran de liste d'où part l'export : celui
     * du back-office (App\Http\Listings\Clients\PostesListing) ou celui du portail
     * client (App\Http\Listings\EspaceClient\PostesListing), tous deux scopés sur
     * un client. L'union est préférée au type de base `Axn\SearchHelpers\Listing`
     * pour garder la garantie qu'on exporte bien un listing de postes : `map()`
     * ci-dessous type ses lignes en `Poste`.
     */
    public function __construct(private readonly PostesListing|PostesListingEspaceClient $listing) {}

    /**
     * Requête filtrée de l'écran de liste, complétée des relations nécessaires
     * aux colonnes agrégées (aucune sous-requête par ligne dans map()).
     *
     * L'export parcourt la requête par tranches (LIMIT/OFFSET) : le tri du
     * listing (`nom`) n'étant pas unique, un tri secondaire sur la clé primaire
     * est ajouté, faute de quoi des postes homonymes pourraient être dupliqués
     * ou omis entre deux tranches (voir le docblock de FromQuery).
     */
    public function query(): QueryBuilder|Builder|Relation
    {
        /** @var Builder<Poste> $query */
        $query = $this->listing->applySearchAndSort($this->listing->buildQuery());

        return $query
            ->with([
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
            $row->date_achat?->format('d/m/Y'),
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
     * Somme des durées de toutes les interventions de toutes les demandes du
     * poste (legacy « Temps global des interventions »).
     *
     * Le total par intervention n'est pas stocké en base : il est recalculé par
     * Intervention::dureeTotaleMinutes() à partir des relations déjà chargées.
     */
    private function tempsTotalInterventionsMinutes(Poste $poste): int
    {
        return (int) $poste->demandesInterventions
            ->flatMap(fn ($demande) => $demande->interventions)
            ->sum(fn (Intervention $intervention): int => $intervention->dureeTotaleMinutes());
    }
}
