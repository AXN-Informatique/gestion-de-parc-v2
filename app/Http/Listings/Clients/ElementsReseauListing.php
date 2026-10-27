<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ElementReseau;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des éléments réseau d'un client (legacy `clt_element_reseau.php`,
 * liste filtrée sur le client courant et triée par libellé).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 *
 * Les caractéristiques sont chiffrées en base (cast `encrypted`) et
 * volontairement pas recherchables : un LIKE SQL sur une colonne chiffrée ne
 * peut rien donner.
 */
class ElementsReseauListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        ElementReseau $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->elementsReseau()->getQuery();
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
        $query
            ->where('libelle', 'like', $search)
            ->orWhere('adresse_ip', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['libelle']), function (Builder $query) use ($search): void {
                $query->where('libelle', 'like', $this->like($search['libelle']));
            })
            ->unless(empty($search['adresse_ip']), function (Builder $query) use ($search): void {
                $query->where('adresse_ip', 'like', $this->like($search['adresse_ip']));
            });
    }
}
