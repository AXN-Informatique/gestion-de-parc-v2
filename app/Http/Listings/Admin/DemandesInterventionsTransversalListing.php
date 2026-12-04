<?php

declare(strict_types=1);

namespace App\Http\Listings\Admin;

use App\Http\Listings\Clients\DemandesInterventionsListing;
use App\Models\Client;
use App\Models\DemandeIntervention;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Demandes d'intervention de tous les clients : même recherche, mêmes filtres et
 * mêmes tris que le listing d'un client, sans le scope client, avec en plus la
 * colonne et le filtre « client ».
 *
 * Le client est chargé avec `withTrashed()` : une demande d'un client archivé
 * reste lisible. Le tri par client passe par une sous-requête plutôt qu'une
 * jointure, qui rendrait ambiguës `deleted_at` et les autres colonnes communes.
 */
class DemandesInterventionsTransversalListing extends DemandesInterventionsListing
{
    public function __construct(DemandeIntervention $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return DemandeIntervention::query()
            ->with([
                'client' => fn ($query) => $query->withTrashed(),
                'etat',
                'service',
                'elementable',
            ])
            ->withCount('interventions');
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'date_demande' => SortDirection::Desc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $query) use ($search): void {
            $query
                ->where('demandes_interventions.titre', 'like', $search)
                ->orWhere('demandes_interventions.numero_affaire', 'like', $search)
                ->orWhereIn('demandes_interventions.client_id', Client::withTrashed()
                    ->select('id')
                    ->where('raison_sociale', 'like', $search));
        });
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        parent::applyAdvancedSearch($query, $search);

        $query->unless(empty($search['client_id']), function (Builder $query) use ($search): void {
            $query->where('demandes_interventions.client_id', (int) $search['client_id']);
        });

        $query->unless(empty($search['client']), function (Builder $query) use ($search): void {
            $query->whereIn('demandes_interventions.client_id', Client::withTrashed()
                ->select('id')
                ->where('raison_sociale', 'like', $this->like($search['client'])));
        });
    }

    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'client_raison_sociale') {
            $query->orderBy(
                Client::withTrashed()
                    ->select('raison_sociale')
                    ->whereColumn('clients.id', 'demandes_interventions.client_id'),
                $direction,
            );

            return;
        }

        $query->orderBy('demandes_interventions.'.$column, $direction);
    }
}
