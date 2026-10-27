<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ContratMaintenance;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des contrats de maintenance d'un client (legacy
 * `contrat_maintenance.php`, dont la liste portait sur tous les clients à la
 * fois, avec une recherche sur la raison sociale et un filtre par état).
 *
 * Le client parent est ici imposé par la route, comme pour toutes les
 * sous-ressources clients depuis la Phase 2 : la recherche sur la raison sociale
 * n'a donc plus lieu d'être, elle est remplacée par une recherche sur le numéro
 * et l'intitulé du contrat. Le filtre par état, lui, est repris tel quel.
 */
class ContratsMaintenanceListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        ContratMaintenance $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->contratsMaintenance()->getQuery()->with([
            'type',
            'etat',
            'periodicite',
            'paiement',
        ]);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        // Les contrats les plus récents d'abord : c'est l'entrée naturelle sur
        // un client qui en a plusieurs générations successives.
        return [
            'date_debut' => SortDirection::Desc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('numero_contrat', 'like', $search)
            ->orWhere('intitule', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['numero_contrat']), function (Builder $query) use ($search): void {
                $query->where('numero_contrat', 'like', $this->like($search['numero_contrat']));
            })
            ->unless(empty($search['intitule']), function (Builder $query) use ($search): void {
                $query->where('intitule', 'like', $this->like($search['intitule']));
            })
            ->unless(empty($search['etat_id']), function (Builder $query) use ($search): void {
                $query->where('etat_id', $search['etat_id']);
            })
            ->unless(empty($search['type_id']), function (Builder $query) use ($search): void {
                $query->where('type_id', $search['type_id']);
            });
    }
}
