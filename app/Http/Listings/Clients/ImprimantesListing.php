<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Imprimante;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des imprimantes d'un client (legacy `clt_imprimante.php`, liste
 * filtrée sur le client courant et triée par nom).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 *
 * Les commentaires sont chiffrés en base (cast `encrypted`) et volontairement
 * pas recherchables : un LIKE SQL sur une colonne chiffrée ne peut rien donner.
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
            ->unless(empty($search['modele_imprimante_id']), function (Builder $query) use ($search): void {
                $query->where('modele_imprimante_id', $search['modele_imprimante_id']);
            })
            ->unless(empty($search['site_id']), function (Builder $query) use ($search): void {
                $query->where('site_id', $search['site_id']);
            });
    }
}
