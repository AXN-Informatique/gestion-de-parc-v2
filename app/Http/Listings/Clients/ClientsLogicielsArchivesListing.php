<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Listing des licences logicielles archivées d'un client.
 *
 * Étend le listing de l'écran principal plutôt que `Axn\SearchHelpers\Listing` :
 * la recherche simple, la recherche avancée et le tri par colonne des archives
 * sont exactement ceux de la liste courante, sans duplication. Seules la portée
 * de la requête et le tri par défaut changent.
 */
class ClientsLogicielsArchivesListing extends ClientsLogicielsListing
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
