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
 * Listing des postes du client connecté (portail self-service, legacy
 * `clt_poste_lst.php` vu depuis un compte client).
 *
 * Même patron que App\Http\Listings\Clients\PostesListing (côté AXN), à une
 * différence près : le client n'est pas celui de la route, c'est celui du garde
 * `client` — il n'y a aucun paramètre `{client}` dans les URL du portail, et donc
 * aucune façon de demander le parc d'un autre.
 *
 * Les deux listings restent distincts plutôt que mutualisés : celui-ci n'offre
 * pas le filtre par processeur (information de production interne, absente des
 * critères utiles à un client) et n'a pas vocation à suivre les évolutions du
 * back-office.
 *
 * Les postes archivés restent hors de la liste : `Client::postes()` applique déjà
 * le soft delete, et le portail n'a pas d'écran « archives » (l'archivage est une
 * action AXN).
 *
 * Tri par défaut : nom croissant, comme côté AXN et comme le legacy.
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
     * Filtres repris du legacy : nom, n° de série, site, service et système
     * d'exploitation.
     *
     * Les notes (« Détails / Chronologie ») et le mot de passe BIOS sont chiffrés
     * en base (cast `encrypted`) et volontairement pas recherchables : un LIKE SQL
     * sur une colonne chiffrée ne peut rien donner.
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
