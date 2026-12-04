<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Listing des objets de compte-rendu archivés d'un client.
 *
 * Étend le listing principal plutôt que `Axn\SearchHelpers\Listing` : recherche et tri identiques,
 * seules la portée de la requête et le tri par défaut changent.
 */
class ObjetsCompteRendusArchivesListing extends ObjetsCompteRendusListing
{
    public function buildQuery(array $params = []): Builder
    {
        return parent::buildQuery($params)->onlyTrashed();
    }

    /**
     * Les archives les plus récentes en premier.
     *
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'deleted_at' => SortDirection::Desc,
        ];
    }
}
