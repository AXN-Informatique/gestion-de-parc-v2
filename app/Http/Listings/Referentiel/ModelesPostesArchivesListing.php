<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Listing des modèles de postes archivés.
 *
 * Étend le listing de l'écran principal plutôt que `Axn\SearchHelpers\Listing` :
 * la recherche simple, la recherche avancée et le tri par colonne des archives
 * sont exactement ceux de la liste courante, sans duplication. Seules la portée
 * de la requête et le tri par défaut changent.
 */
class ModelesPostesArchivesListing extends ModelesPostesListing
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

    /**
     * La requête joint `marques` et `types_postes` : un `deleted_at` non qualifié y serait ambigu.
     */
    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'deleted_at') {
            $query->orderBy('modeles_postes.deleted_at', $direction);

            return;
        }

        parent::applyColumnSort($query, $column, $direction);
    }
}
