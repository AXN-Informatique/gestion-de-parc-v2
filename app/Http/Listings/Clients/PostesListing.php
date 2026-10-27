<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Poste;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des postes d'un client (legacy `clt_poste_lst.php`, liste filtrée par
 * `$SQL_WhereClient`).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 *
 * Les critères de recherche du legacy portant sur l'imprimante et le logiciel ne
 * sont pas repris : ces deux domaines ne sont pas encore migrés (phases 4 et 5).
 * Les commentaires et le mot de passe BIOS sont chiffrés en base (cast
 * `encrypted`) et volontairement pas recherchables : un LIKE SQL sur une colonne
 * chiffrée ne peut rien donner.
 */
class PostesListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        Poste $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->postes()->getQuery()->with([
            'site',
            'service',
            'os',
            'processeur',
            'modelePoste.marque',
            'modelePoste.typePoste',
            // Colonne « Utilisateurs » de la liste legacy, agrégée par ligne.
            'utilisateurs',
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
            })
            ->unless(empty($search['service_id']), function (Builder $query) use ($search): void {
                $query->where('service_id', $search['service_id']);
            })
            ->unless(empty($search['os_id']), function (Builder $query) use ($search): void {
                $query->where('os_id', $search['os_id']);
            })
            ->unless(empty($search['processeur_id']), function (Builder $query) use ($search): void {
                $query->where('processeur_id', $search['processeur_id']);
            });
    }
}
