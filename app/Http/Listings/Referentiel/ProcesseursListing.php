<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Processeur;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des processeurs (legacy `processeur.php:108`,
 * `SELECT * FROM t04_processeur ORDER BY nom_processeur`, archivés compris,
 * sans pagination sur 502 lignes). Décision D35.
 */
class ProcesseursListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(Processeur $model, Request $request)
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
            'nom' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where('nom', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['nom']), function (Builder $query) use ($search): void {
                $query->where('nom', 'like', $this->like($search['nom']));
            })
            ->unless(empty($search['compatible_windows_11']), function (Builder $query) use ($search): void {
                $query->where('compatible_windows_11', (int) $search['compatible_windows_11'] === 1);
            });
    }
}
