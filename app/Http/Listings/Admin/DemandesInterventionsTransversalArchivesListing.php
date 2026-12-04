<?php

declare(strict_types=1);

namespace App\Http\Listings\Admin;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Demandes d'intervention archivées, tous clients confondus.
 */
class DemandesInterventionsTransversalArchivesListing extends DemandesInterventionsTransversalListing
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
