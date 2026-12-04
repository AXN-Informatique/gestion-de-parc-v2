<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ContratMaintenance;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des contrats de maintenance d'un client (legacy `contrat_maintenance.php`, liste tous clients avec recherche sur la raison sociale et filtre par état).
 * Client imposé par la route : recherche sur le numéro et l'intitulé du contrat à la place de la raison sociale ; filtre par état repris tel quel.
 */
class ContratsMaintenanceListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        ContratMaintenance $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->contratsMaintenance()->getQuery()->with([
            'type',
            'etat',
            'periodicite',
            'paiement',
        ]);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        // Contrats les plus récents d'abord (un client en a plusieurs générations).
        return [
            'date_debut' => SortDirection::Desc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('numero_contrat', 'like', $search)
            ->orWhere('intitule', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['numero_contrat']), function (Builder $query) use ($search): void {
                $query->where('numero_contrat', 'like', $this->like($search['numero_contrat']));
            })
            ->unless(empty($search['intitule']), function (Builder $query) use ($search): void {
                $query->where('intitule', 'like', $this->like($search['intitule']));
            })
            ->unless(empty($search['etat_id']), function (Builder $query) use ($search): void {
                $query->where('etat_id', $search['etat_id']);
            })
            ->unless(empty($search['type_id']), function (Builder $query) use ($search): void {
                $query->where('type_id', $search['type_id']);
            });
    }
}
