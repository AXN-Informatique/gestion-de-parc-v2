<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Procedure;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;

/**
 * Listing des procédures documentaires d'un client (legacy `procedure.php`,
 * liste filtrée sur le client courant et triée par titre).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 *
 * La description est chiffrée en base (cast `encrypted`) et volontairement pas
 * recherchable : un LIKE SQL sur une colonne chiffrée ne peut rien donner. Seul
 * le titre l'est — c'est aussi la seule colonne sur laquelle le legacy triait.
 *
 * Le nombre de fichiers joints n'est pas recompté ligne par ligne comme le
 * legacy (une requête par ligne affichée) mais agrégé en une seule requête.
 */
class ProceduresListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        Procedure $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->procedures()->getQuery()
            ->withCount([
                'media as fichiers_count' => function (EloquentBuilder $query): void {
                    $query->where('collection_name', Procedure::COLLECTION_FICHIERS_JOINTS);
                },
            ]);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'titre' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where('procedures.titre', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['titre']), function (Builder $query) use ($search): void {
                $query->where('procedures.titre', 'like', $this->like($search['titre']));
            })
            ->unless(empty($search['visible_client']), function (Builder $query) use ($search): void {
                $query->where('procedures.visible_client', (int) $search['visible_client'] === 1);
            });
    }
}
