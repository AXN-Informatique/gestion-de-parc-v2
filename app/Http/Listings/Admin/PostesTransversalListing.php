<?php

declare(strict_types=1);

namespace App\Http\Listings\Admin;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Poste;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Recherche transversale de postes, tous clients confondus (legacy
 * `recherche.php`).
 *
 * Premier listing du projet à ne pas être scopé sur un client : la requête part
 * de `Poste` et non de `$client->postes()`, d'où ce sous-répertoire `Admin`
 * distinct de `Listings\Clients` (écrans d'un client donné). C'est bien l'objet
 * de l'écran legacy — chercher un poste dans tout le parc AXN à partir d'un
 * critère (un utilisateur, une imprimante, une licence…), sans savoir à l'avance
 * de quel client il relève.
 *
 * **Postes archivés inclus** : le legacy listait actifs et inactifs ensemble,
 * affichait la colonne « Actif » et proposait une case à cocher pour ne garder
 * que les actifs. Reproduire ce comportement impose `withTrashed()` ici, sans
 * écran « archives » séparé — à l'inverse des listings scopés client, où la
 * dépréciation d'un poste le sort de la liste.
 *
 * Les 3 filtres que le listing scopé client (`Listings\Clients\PostesListing`)
 * n'a jamais eus sont repris ici : utilisateur, imprimante et logiciel. Ils
 * avaient été écartés en Phase 3 faute de domaines migrés (imprimantes en
 * Phase 4, licences en Phase 5) — les deux le sont désormais.
 *
 * Périmètre des listes déroulantes, fidèle au legacy (voir
 * `RecherchePostesController`) : utilisateurs, imprimantes et services actifs
 * uniquement ; processeurs et licences sans filtre d'activité. Les filtres
 * correspondants suivent le même partage, d'où les `withTrashed()` ciblés
 * ci-dessous.
 */
class PostesTransversalListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        Poste $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return Poste::withTrashed()
            ->select([
                'postes.*',
                // Les colonnes affichées sont prises sur les jointures plutôt que
                // sur des relations chargées : aucune requête par ligne, et un
                // service, un modèle ou une marque archivé reste lisible (une
                // jointure ignore le filtre d'archivage des relations Eloquent).
                'clients.raison_sociale as client_raison_sociale',
                'marques.libelle as marque_libelle',
                'modeles_postes.modele as modele_poste_modele',
                'types_postes.libelle as type_poste_libelle',
                'services.nom as service_nom',
            ])
            ->join('clients', 'clients.id', '=', 'postes.client_id')
            ->leftJoin('modeles_postes', 'modeles_postes.id', '=', 'postes.modele_poste_id')
            ->leftJoin('listes as marques', 'marques.id', '=', 'modeles_postes.marque_id')
            ->leftJoin('listes as types_postes', 'types_postes.id', '=', 'modeles_postes.type_poste_id')
            ->leftJoin('services', 'services.id', '=', 'postes.service_id')
            // Tri primaire non négociable, comme le `ORDER BY poste_actif DESC`
            // du legacy : les postes encore en service d'abord, quelle que soit
            // la colonne choisie par l'utilisateur, qui vient s'ajouter ensuite.
            ->orderByRaw('postes.deleted_at is null desc');
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'client_raison_sociale' => SortDirection::Asc,
        ];
    }

    /**
     * Aucune boîte de recherche rapide n'est exposée par l'écran : le legacy n'en
     * avait pas, tout passe par les listes déroulantes de critères. La méthode
     * reste implémentée (elle est abstraite dans la classe de base) et se
     * comporte sainement si un `?s=` textuel arrive malgré tout dans l'URL.
     */
    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('postes.nom', 'like', $search)
            ->orWhere('clients.raison_sociale', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['utilisateur_id']), function (Builder $query) use ($search): void {
                $query->whereHas('utilisateurs', function (Builder $query) use ($search): void {
                    $query->where('utilisateurs.id', $search['utilisateur_id']);
                });
            })
            ->unless(empty($search['imprimante_id']), function (Builder $query) use ($search): void {
                $query->whereHas('imprimantes', function (Builder $query) use ($search): void {
                    $query->where('imprimantes.id', $search['imprimante_id']);
                });
            })
            ->unless(empty($search['client_logiciel_id']), function (Builder $query) use ($search): void {
                // Licences archivées comprises : la liste déroulante les propose
                // (le legacy ne filtrait rien sur ce critère), le filtre doit
                // donc pouvoir les retrouver.
                $query->whereHas('logiciels', function (Builder $query) use ($search): void {
                    $query->withTrashed()->where('clients_logiciels.id', $search['client_logiciel_id']);
                });
            })
            ->unless(empty($search['processeur_id']), function (Builder $query) use ($search): void {
                $query->where('postes.processeur_id', $search['processeur_id']);
            })
            ->unless(empty($search['service_id']), function (Builder $query) use ($search): void {
                $query->where('postes.service_id', $search['service_id']);
            })
            ->unless(empty($search['os_id']), function (Builder $query) use ($search): void {
                $query->where('postes.os_id', $search['os_id']);
            })
            ->unless(empty($search['actif']), function (Builder $query): void {
                // Case à cocher « Poste actif » du legacy (`poste_actif = 1`),
                // devenue « non archivé » depuis le chantier d'archivage.
                $query->whereNull('postes.deleted_at');
            });
    }

    /**
     * Les jointures de l'écran amènent plusieurs colonnes homonymes
     * (`nom`, `libelle`, `deleted_at`…) : un tri sur un nom non qualifié serait
     * ambigu pour MySQL, d'où la qualification explicite des colonnes du poste.
     */
    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if (\in_array($column, ['nom', 'numero_serie', 'date_achat', 'deleted_at'], true)) {
            $query->orderBy('postes.'.$column, $direction);

            return;
        }

        parent::applyColumnSort($query, $column, $direction);
    }
}
