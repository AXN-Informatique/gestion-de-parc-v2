<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ElementReseau;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des éléments réseau du client connecté (portail self-service, legacy
 * `clt_element_reseau.php` vu depuis un compte client).
 *
 * Même patron que App\Http\Listings\Clients\ElementsReseauListing (côté AXN), au
 * client près : il vient du garde `client`, pas de la route — il n'y a aucun
 * paramètre `{client}` dans les URL du portail.
 *
 * Les éléments archivés restent hors de la liste : `Client::elementsReseau()`
 * applique déjà le soft delete, et le portail n'a pas d'écran « archives »
 * (l'archivage est une action AXN).
 *
 * Les caractéristiques sont chiffrées en base (cast `encrypted`) et
 * volontairement pas recherchables : un LIKE SQL sur une colonne chiffrée ne peut
 * rien donner.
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
