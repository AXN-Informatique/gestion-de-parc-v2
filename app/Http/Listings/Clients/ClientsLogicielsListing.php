<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ClientLogiciel;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des licences logicielles d'un client (legacy `clt_logiciel.php`, triée par éditeur puis nom de logiciel), toujours scopé sur le client de la route.
 * Le nom du logiciel est joint pour rester recherchable et triable en SQL. Les commentaires AXN (cast `encrypted`) ne sont pas recherchables.
 * Le comptage des postes par licence est chargé en amont, pas ligne par ligne comme le legacy.
 */
class ClientsLogicielsListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        ClientLogiciel $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->logiciels()->getQuery()
            ->select([
                'clients_logiciels.*',
                'logiciels.nom as logiciel_nom',
            ])
            ->join('logiciels', 'logiciels.id', '=', 'clients_logiciels.logiciel_id')
            ->with(['logiciel.editeur', 'typeLicence', 'postes.site'])
            ->withCount('postes');
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'logiciel_nom' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('logiciels.nom', 'like', $search)
            ->orWhere('clients_logiciels.numero_serie', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['logiciel_nom']), function (Builder $query) use ($search): void {
                $query->where('logiciels.nom', 'like', $this->like($search['logiciel_nom']));
            })
            ->unless(empty($search['numero_serie']), function (Builder $query) use ($search): void {
                $query->where('clients_logiciels.numero_serie', 'like', $this->like($search['numero_serie']));
            })
            ->unless(empty($search['type_licence_id']), function (Builder $query) use ($search): void {
                $query->where('clients_logiciels.type_licence_id', $search['type_licence_id']);
            })
            ->unless(empty($search['conformite']), function (Builder $query) use ($search): void {
                if ($search['conformite'] === 'anomalies') {
                    // `applyAdvancedSearch()` est englobée dans un where(Closure) par Listing::applySearch() : un HAVING serait
                    // perdu (addNestedWhereQuery() ne remonte que les WHERE). Le compteur de postes est donc une sous-requête corrélée dans le WHERE.
                    $posesEquipes = '(select count(*) from postes_clients_logiciels'
                        .' where postes_clients_logiciels.client_logiciel_id = clients_logiciels.id)';

                    $query->whereRaw(
                        "($posesEquipes > clients_logiciels.nombre_licences AND clients_logiciels.nombre_licences IS NOT NULL)"
                        ." OR $posesEquipes = 0"
                    );
                }
            });
    }
}
