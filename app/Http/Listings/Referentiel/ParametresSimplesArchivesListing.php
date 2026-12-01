<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Listing des éléments archivés d'un paramètre simple.
 *
 * Reprend la recherche de l'écran principal ; les archives ne se réordonnent
 * pas, elles sont donc paginées et triables par colonne.
 */
class ParametresSimplesArchivesListing extends ParametresSimplesListing
{
    public function buildQuery(array $params = []): Builder
    {
        return parent::buildQuery($params)->onlyTrashed();
    }

    protected function initialiserPagination(): void
    {
        $this->setDefaultPerPage(50);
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
