<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Procedure;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;

/**
 * Listing des procédures documentaires du client connecté (portail, legacy `procedure.php` côté client).
 * Même patron que App\Http\Listings\Clients\ProceduresListing, avec deux différences :
 *  1. Le client vient du garde `client`, pas de la route.
 *  2. **Filtre `visible_client` obligatoire** (legacy `$sql_visible` hors profil `ADM`) : une procédure non visible est un document interne AXN. C'est un critère de liste, pas une capacité de policy (qui l'applique de son côté sur la fiche).
 * Description chiffrée (cast `encrypted`), non recherchable : seul le titre l'est. Fichiers joints comptés en une requête.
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
            ->where('procedures.visible_client', true)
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
        $query->unless(empty($search['titre']), function (Builder $query) use ($search): void {
            $query->where('procedures.titre', 'like', $this->like($search['titre']));
        });
    }
}
