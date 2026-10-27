<?php

declare(strict_types=1);

namespace App\Http\Listings\Concerns;

use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * `Axn\SearchHelpers\Listing` fait confiance sans validation au paramètre `o[]`
 * reçu du navigateur (`?o[colonne]=direction`) : une direction hors {-1,0,1}
 * lève une `ValueError` non catchée dans `getSortParams()`, et un nom de
 * colonne inexistant remonte une erreur SQL brute (`SQLSTATE[42S22]`) — les
 * deux en 500. Trouvé en vérification transverse post-Phase 11, transverse à
 * tous les listings du projet puisqu'aucun n'ajoutait de garde par-dessus le
 * comportement du package.
 *
 * Pas de liste blanche de colonnes ici : plusieurs listings trient par défaut
 * sur une colonne aliasée issue d'une jointure (`logiciel_nom`, `marque_libelle`,
 * `identifiant_utilise`...) qu'un `Schema::hasColumn()` sur la table du modèle
 * rejetterait à tort. Le tri invalide est donc neutralisé au niveau de son
 * effet (direction ignorée, ou tri abandonné après l'échec SQL) plutôt que par
 * une validation a priori du nom de colonne.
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

            // Colonne de tri inexistante reçue depuis l'URL : on retombe sur
            // une requête sans tri plutôt qu'un 500 brut, sur une nouvelle
            // requête de base (celle passée en paramètre porte déjà l'ORDER BY
            // fautif appliqué par le premier passage).
            $this->sortDisabledAfterInvalidColumn = true;

            return $this->executeQuery($this->buildQuery());
        }
    }
}
