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
 * Listing des licences logicielles d'un client (legacy `clt_logiciel.php`,
 * liste filtrée sur le client courant, triée par éditeur puis nom de logiciel).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 *
 * Le nom du logiciel n'appartenant pas à la table, il est joint pour rester
 * recherchable et triable en SQL. Les commentaires AXN sont chiffrés en base
 * (cast `encrypted`) et volontairement pas recherchables : un LIKE SQL sur une
 * colonne chiffrée ne peut rien donner.
 *
 * Le comptage des postes par licence n'est pas refait ligne par ligne comme le
 * legacy (une requête par ligne affichée) : la relation est chargée en amont.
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
            ->with(['logiciel.editeur', 'typeLicence'])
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
                    // `applyAdvancedSearch()` est englobée dans un where(Closure) par
                    // Listing::applySearch() : un HAVING posé ici serait silencieusement
                    // perdu (addNestedWhereQuery() ne remonte que les WHERE). On réécrit
                    // donc le compteur de postes en sous-requête corrélée dans le WHERE
                    // plutôt que de réutiliser l'alias `postes_count` du withCount().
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
