<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Liste;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des éléments de listes (legacy `liste.php:134`).
 *
 * Le legacy affichait les 672 lignes d'un seul bloc, toutes familles confondues,
 * archivés compris, sans pagination ni recherche, triées par
 * `famille, ordre, libelle` (R00-6). Décision D35 : pagination, recherche et tri
 * via axn/laravel-search-helpers ; le tri par défaut reproduit celui du legacy,
 * corrigé de l'inversion due à `ordre = 0` (D8).
 */
class ListesListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(Liste $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'famille' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('libelle', 'like', $search)
            ->orWhere('code', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['famille']), function (Builder $query) use ($search): void {
                $query->where('famille', $search['famille']);
            })
            ->unless(empty($search['libelle']), function (Builder $query) use ($search): void {
                $query->where('libelle', 'like', $this->like($search['libelle']));
            });
    }

    /**
     * Le tri par famille entraîne celui du legacy : `famille, ordre, libelle`.
     */
    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'famille') {
            $query
                ->orderBy('famille', $direction)
                ->orderByRaw('CASE WHEN ordre IS NULL OR ordre = 0 THEN 1 ELSE 0 END')
                ->orderBy('ordre')
                ->orderBy('libelle');

            return;
        }

        parent::applyColumnSort($query, $column, $direction);
    }
}
