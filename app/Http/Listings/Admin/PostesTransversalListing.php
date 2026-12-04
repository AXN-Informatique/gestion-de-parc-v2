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
 * Recherche transversale de postes, tous clients confondus (legacy `recherche.php`).
 * Premier listing non scopé sur un client (requête depuis `Poste`, d'où `Admin` et non `Listings\Clients`) : chercher un poste dans tout le parc par un critère (utilisateur, imprimante, licence…).
 * **Archivés inclus** (`withTrashed()`, sans écran « archives ») : le legacy listait actifs et inactifs avec la colonne « Actif » et une case pour ne garder que les actifs.
 * Filtres utilisateur, imprimante et logiciel (absents de `Listings\Clients\PostesListing`, écartés en Phase 3 faute de domaines migrés).
 * Listes déroulantes fidèles au legacy (voir `RecherchePostesController`) : utilisateurs, imprimantes et services actifs seulement ; processeurs et licences sans filtre ; les filtres suivent, d'où les `withTrashed()` ciblés.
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
                // Colonnes prises sur les jointures plutôt que sur des relations : aucune requête par ligne, et un
                // service, modèle ou marque archivé reste lisible (une jointure ignore le filtre d'archivage).
                'clients.raison_sociale as client_raison_sociale',
                'marques.libelle as marque_libelle',
                'modeles_postes.modele as modele_poste_modele',
                'types_postes.libelle as type_poste_libelle',
                'services.nom as service_nom',
            ])
            ->join('clients', 'clients.id', '=', 'postes.client_id')
            ->leftJoin('modeles_postes', 'modeles_postes.id', '=', 'postes.modele_poste_id')
            ->leftJoin('marques', 'marques.id', '=', 'modeles_postes.marque_id')
            ->leftJoin('types_postes', 'types_postes.id', '=', 'modeles_postes.type_poste_id')
            ->leftJoin('services', 'services.id', '=', 'postes.service_id')
            // Tri primaire non négociable (legacy `ORDER BY poste_actif DESC`) : postes en service d'abord,
            // puis la colonne choisie.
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
     * Pas de recherche rapide exposée (le legacy n'en avait pas). Méthode abstraite implémentée
     * quand même, saine si un `?s=` arrive dans l'URL.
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
                // Licences archivées comprises : la liste déroulante les propose (le legacy ne filtrait rien),
                // le filtre doit donc les retrouver.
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
     * Les jointures amènent des colonnes homonymes (`nom`, `libelle`, `deleted_at`…) :
     * d'où la qualification explicite des colonnes du poste dans le tri.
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
