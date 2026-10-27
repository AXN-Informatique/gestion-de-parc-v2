<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Site;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des sites d'un client (legacy `clt.php` / `clt_site_pop.php`, liste
 * des sites rattachés au client courant).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 */
class SitesListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        Site $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->sites()->getQuery();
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
        $query
            ->where('nom', 'like', $search)
            ->orWhere('ville', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['nom']), function (Builder $query) use ($search): void {
                $query->where('nom', 'like', $this->like($search['nom']));
            })
            ->unless(empty($search['ville']), function (Builder $query) use ($search): void {
                $query->where('ville', 'like', $this->like($search['ville']));
            });
    }
}
