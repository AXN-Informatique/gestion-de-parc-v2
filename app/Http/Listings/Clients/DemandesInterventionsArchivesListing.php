<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Listing des demandes d'intervention archivées d'un client : mêmes recherche et
 * tris que la liste courante, seules la portée et le tri par défaut changent.
 */
class DemandesInterventionsArchivesListing extends DemandesInterventionsListing
{
    public function buildQuery(array $params = []): Builder
    {
        return parent::buildQuery($params)->onlyTrashed();
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'deleted_at' => SortDirection::Desc,
        ];
    }
}
