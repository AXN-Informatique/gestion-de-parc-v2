<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ElementTelecom;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des éléments télécom du client connecté (portail self-service, legacy
 * `clt_element_telecom.php` vu depuis un compte client).
 *
 * Même patron que App\Http\Listings\Clients\ElementsTelecomListing (côté AXN), au
 * client près : il vient du garde `client`, pas de la route.
 *
 * Le modèle est le plus pauvre du parc : un libellé, et rien d'autre à
 * rechercher — ni adresse IP, ni caractéristiques (cf.
 * `doc/analyse-metier/07-reseau-telecom.md`).
 */
class ElementsTelecomListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        ElementTelecom $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->elementsTelecom()->getQuery();
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'libelle' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where('libelle', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['libelle']), function (Builder $query) use ($search): void {
                $query->where('libelle', 'like', $this->like($search['libelle']));
            });
    }
}
