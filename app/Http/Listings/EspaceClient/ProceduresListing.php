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
 * Listing des procédures documentaires du client connecté (portail
 * self-service, legacy `procedure.php` vu depuis un compte client).
 *
 * Même patron que App\Http\Listings\Clients\ProceduresListing (côté AXN), à deux
 * différences près :
 *
 *  1. Le client vient du garde `client`, pas de la route — il n'y a aucun
 *     paramètre `{client}` dans les URL du portail.
 *  2. **Filtre `visible_client` obligatoire.** Le legacy ajoutait `$sql_visible`
 *     (`AND visible_client = '1'`) à la requête de liste dès que le profil
 *     connecté n'était pas `ADM` : une procédure non cochée « visible au client »
 *     est un document de travail interne AXN, elle ne doit jamais apparaître
 *     dans une liste servie au client. Ce filtre est porté ici, pas dans la
 *     policy : c'est un critère de liste, pas une capacité par ligne (la policy
 *     applique la sienne, de son côté, sur la consultation d'une fiche).
 *
 * La description est chiffrée en base (cast `encrypted`) et volontairement pas
 * recherchable : un LIKE SQL sur une colonne chiffrée ne peut rien donner. Seul
 * le titre l'est — c'est aussi la seule colonne sur laquelle le legacy triait.
 *
 * Le nombre de fichiers joints est agrégé en une seule requête, là où le legacy
 * comptait ligne par ligne.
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
