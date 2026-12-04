<?php

declare(strict_types=1);

namespace App\Http\Listings\Admin;

use App\Http\Listings\Clients\ContratsMaintenanceListing;
use App\Models\Client;
use App\Models\ContratMaintenance;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Contrats de maintenance de tous les clients : mêmes filtres et mêmes tris que
 * le listing d'un client, sans le scope client, avec en plus la colonne et le
 * filtre « client » et le filtre rapide « en cours » (`s[groupe]=en_cours`).
 *
 * Le tri par client passe par une sous-requête plutôt qu'une jointure, qui
 * rendrait ambiguës les colonnes communes.
 */
class ContratsMaintenanceTransversalListing extends ContratsMaintenanceListing
{
    public function __construct(ContratMaintenance $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return ContratMaintenance::query()->with([
            'client' => fn ($query) => $query->withTrashed(),
            'type',
            'etat',
        ]);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'date_debut' => SortDirection::Desc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $query) use ($search): void {
            $query
                ->where('contrats_maintenance.numero_contrat', 'like', $search)
                ->orWhere('contrats_maintenance.intitule', 'like', $search)
                ->orWhereIn('contrats_maintenance.client_id', Client::withTrashed()
                    ->select('id')
                    ->where('raison_sociale', 'like', $search));
        });
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['numero_contrat']), function (Builder $query) use ($search): void {
                $query->where('contrats_maintenance.numero_contrat', 'like', $this->like($search['numero_contrat']));
            })
            ->unless(empty($search['intitule']), function (Builder $query) use ($search): void {
                $query->where('contrats_maintenance.intitule', 'like', $this->like($search['intitule']));
            })
            ->unless(empty($search['etat_id']), function (Builder $query) use ($search): void {
                $query->where('contrats_maintenance.etat_id', $search['etat_id']);
            })
            ->unless(empty($search['type_id']), function (Builder $query) use ($search): void {
                $query->where('contrats_maintenance.type_id', $search['type_id']);
            })
            ->unless(empty($search['client_id']), function (Builder $query) use ($search): void {
                $query->where('contrats_maintenance.client_id', (int) $search['client_id']);
            })
            ->unless(empty($search['client']), function (Builder $query) use ($search): void {
                $query->whereIn('contrats_maintenance.client_id', Client::withTrashed()
                    ->select('id')
                    ->where('raison_sociale', 'like', $this->like($search['client'])));
            })
            ->when(($search['groupe'] ?? null) === 'en_cours', function (Builder $query): void {
                $query->enCours();
            });
    }

    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'client_raison_sociale') {
            $query->orderBy(
                Client::withTrashed()
                    ->select('raison_sociale')
                    ->whereColumn('clients.id', 'contrats_maintenance.client_id'),
                $direction,
            );

            return;
        }

        $query->orderBy('contrats_maintenance.'.$column, $direction);
    }
}
