<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\ParametreSimple;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing d'un paramètre simple (marques, types de postes, états de tâche…).
 *
 * Pattern « sortable » du générateur de CRUD AXN (thème
 * sb-admin-parameter-modal) : l'ordre se règle par glisser-déposer, la liste est
 * donc affichée en entier, sans pagination, triée par `ordre`.
 */
class ParametresSimplesListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(ParametreSimple $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->initialiserPagination();
    }

    /**
     * Pas de pagination : le glisser-déposer renumérote toute la liste.
     */
    protected function initialiserPagination(): void
    {
        $this->setPerPage(0);
        $this->usePerPageSelect(false);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'ordre' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where('libelle', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query->unless(empty($search['libelle']), function (Builder $query) use ($search): void {
            $query->where('libelle', 'like', $this->like($search['libelle']));
        });
    }

    /**
     * À ordre égal (éléments restaurés), le libellé départage.
     */
    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        parent::applyColumnSort($query, $column, $direction);

        if ($column === 'ordre') {
            $query->orderBy('libelle');
        }
    }
}
