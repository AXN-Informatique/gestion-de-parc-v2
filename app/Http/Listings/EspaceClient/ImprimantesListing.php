<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Imprimante;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des imprimantes du client connecté (portail self-service, legacy
 * `clt_imprimante.php` vu depuis un compte client).
 *
 * Même patron que App\Http\Listings\Clients\ImprimantesListing (côté AXN), au
 * client près : il vient du garde `client`, pas de la route — il n'y a aucun
 * paramètre `{client}` dans les URL du portail.
 *
 * Les imprimantes archivées restent hors de la liste : `Client::imprimantes()`
 * applique déjà le soft delete, et le portail n'a pas d'écran « archives »
 * (l'archivage est une action AXN).
 *
 * Les commentaires AXN sont chiffrés en base (cast `encrypted`), pas
 * recherchables et jamais affichés côté portail.
 */
class ImprimantesListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        Imprimante $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->imprimantes()->getQuery()->with([
            'site',
            'modeleImprimante.marque',
        ]);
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
            ->orWhere('numero_serie', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['nom']), function (Builder $query) use ($search): void {
                $query->where('nom', 'like', $this->like($search['nom']));
            })
            ->unless(empty($search['numero_serie']), function (Builder $query) use ($search): void {
                $query->where('numero_serie', 'like', $this->like($search['numero_serie']));
            })
            ->unless(empty($search['site_id']), function (Builder $query) use ($search): void {
                $query->where('site_id', $search['site_id']);
            });
    }
}
