<?php

declare(strict_types=1);

namespace App\Http\Listings\Referentiel;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\ModelePoste;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des modèles de postes (legacy `modele_poste.php:146-153`).
 *
 * Le legacy joignait deux fois `t00_liste` en LEFT JOIN (vestige d'avant la mise
 * en NOT NULL des FK en 2017) et triait par `marque, type, modèle`, sur 1149
 * lignes sans pagination. Décision D35 : pagination, recherche et tri.
 */
class ModelesPostesListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(ModelePoste $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->model->query()
            ->select([
                'modeles_postes.*',
                'marques.libelle as marque_libelle',
                'types.libelle as type_libelle',
            ])
            ->join('listes as marques', 'marques.id', '=', 'modeles_postes.marque_id')
            ->join('listes as types', 'types.id', '=', 'modeles_postes.type_poste_id')
            ->with(['marque', 'typePoste']);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'marque_libelle' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('modeles_postes.modele', 'like', $search)
            ->orWhere('marques.libelle', 'like', $search)
            ->orWhere('types.libelle', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['marque_id']), function (Builder $query) use ($search): void {
                $query->where('modeles_postes.marque_id', $search['marque_id']);
            })
            ->unless(empty($search['type_poste_id']), function (Builder $query) use ($search): void {
                $query->where('modeles_postes.type_poste_id', $search['type_poste_id']);
            })
            ->unless(empty($search['modele']), function (Builder $query) use ($search): void {
                $query->where('modeles_postes.modele', 'like', $this->like($search['modele']));
            });
    }

    /**
     * Le tri par marque entraîne celui du legacy : `marque, type, modèle`.
     */
    protected function applyColumnSort(Builder $query, string $column, string $direction): void
    {
        if ($column === 'marque_libelle') {
            $query
                ->orderBy('marques.libelle', $direction)
                ->orderBy('types.libelle')
                ->orderBy('modeles_postes.modele');

            return;
        }

        parent::applyColumnSort($query, $column, $direction);
    }
}
