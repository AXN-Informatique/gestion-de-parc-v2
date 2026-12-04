<?php

declare(strict_types=1);

namespace App\Http\Listings\Concerns;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * `Axn\SearchHelpers\Listing` ne valide pas le paramètre `o[]` : une direction hors {-1,0,1} lève une `ValueError`, une colonne inexistante une erreur SQL brute (`SQLSTATE[42S22]`), toutes deux en 500.
 * Pas de liste blanche de colonnes : certains tris portent sur des colonnes aliasées de jointure (`logiciel_nom`, `marque_libelle`, `identifiant_utilise`…) qu'un `Schema::hasColumn()` rejetterait. Le tri invalide est neutralisé à l'effet (direction ignorée, ou tri abandonné après l'échec SQL).
 */
trait IgnoreInvalidSortParams
{
    private bool $sortDisabledAfterInvalidColumn = false;

    /**
     * @return array<string, SortDirection>
     */
    public function getSortParams(): array
    {
        $params = $this->request->query('o') ?: $this->defaultSortParams();

        $resolved = [];

        foreach ($params as $column => $direction) {
            if ($direction instanceof SortDirection) {
                $resolved[$column] = $direction;

                continue;
            }

            $direction = SortDirection::tryFrom((int) $direction);

            if ($direction !== null) {
                $resolved[$column] = $direction;
            }
        }

        return $resolved;
    }

    protected function applySort(Builder $query, array $sort): void
    {
        if ($this->sortDisabledAfterInvalidColumn) {
            return;
        }

        parent::applySort($query, $sort);
    }

    protected function executeQuery(Builder $query): Collection|Paginator
    {
        try {
            return parent::executeQuery($query);
        } catch (QueryException $queryException) {
            if ($queryException->getCode() !== '42S22' || $this->sortDisabledAfterInvalidColumn) {
                throw $queryException;
            }

            // Colonne de tri inexistante : retomber sur une requête sans tri plutôt qu'un 500, sur une nouvelle
            // requête de base (celle passée en paramètre porte déjà l'ORDER BY fautif).
            $this->sortDisabledAfterInvalidColumn = true;

            return $this->executeQuery($this->buildQuery());
        }
    }
}
