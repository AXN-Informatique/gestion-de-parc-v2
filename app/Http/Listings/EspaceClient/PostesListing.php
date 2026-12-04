<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Poste;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des postes du client connecté (portail, legacy `clt_poste_lst.php` côté client).
 * Même patron que App\Http\Listings\Clients\PostesListing, mais le client vient du garde `client` (pas de `{client}` dans les URL).
 * Listings distincts : pas de filtre processeur (information interne AXN), pas de suivi du back-office.
 * Postes archivés exclus (`Client::postes()` applique le soft delete ; l'archivage est une action AXN).
 * Tri par défaut : nom croissant.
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

    /**
     * Filtres du legacy : nom, n° de série, site, service et système d'exploitation.
     * Notes et mot de passe BIOS (cast `encrypted`) non recherchables.
     */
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
            });
    }
}
