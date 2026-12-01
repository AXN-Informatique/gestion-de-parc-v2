<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Logiciel;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing du catalogue des logiciels (legacy `logiciel.php`,
 * `SELECT * FROM t08_logiciel LEFT JOIN t00_liste ... ORDER BY nom_logiciel`,
 * archivés compris, sans pagination sur 935 lignes). Décision D35 :
 * pagination, recherche et tri.
 *
 * L'éditeur est joint en LEFT JOIN (264 lignes sans éditeur) : un INNER JOIN,
 * comme sur `modeles_postes`, masquerait un quart du catalogue.
 */
class LogicielsListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(Logiciel $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->model->query()
            ->select([
                'logiciels.*',
                'editeurs.libelle as editeur_libelle',
            ])
            ->leftJoin('editeurs_logiciels as editeurs', 'editeurs.id', '=', 'logiciels.editeur_id')
            ->with('editeur');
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
        $query->where('logiciels.nom', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['nom']), function (Builder $query) use ($search): void {
                $query->where('logiciels.nom', 'like', $this->like($search['nom']));
            })
            ->unless(empty($search['editeur_id']), function (Builder $query) use ($search): void {
                $query->where('logiciels.editeur_id', $search['editeur_id']);
            });
    }

    /**
     * Le tri porte sur les colonnes qualifiées : la requête joint `editeurs_logiciels`, un
     * `nom` non qualifié y serait ambigu.
     */
    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'nom') {
            $query->orderBy('logiciels.nom', $direction);

            return;
        }

        parent::applyColumnSort($query, $column, $direction);
    }
}
