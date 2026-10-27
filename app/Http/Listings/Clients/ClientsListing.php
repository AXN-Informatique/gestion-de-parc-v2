<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des clients (legacy `clt.php`, annuaire affiché d'un bloc en bas de
 * page, trié par raison sociale, sans pagination ni recherche sur 381 lignes).
 */
class ClientsListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(Client $model, Request $request)
    {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    /**
     * Statut de contrat affiché en tête de liste : compte les contrats actifs
     * (couvrant la date du jour) et signale ceux qui expirent sous 30 jours,
     * sans charger chaque client pour éviter un N+1 (pattern déjà utilisé par
     * DemandesInterventionsListing::buildQuery() avec withCount).
     */
    public function buildQuery(array $params = []): Builder
    {
        return $this->model->query()
            ->withCount(['contratsMaintenance as contrats_actifs_count' => fn ($query) => $query
                ->whereDate('date_debut', '<=', now())
                ->whereDate('date_fin', '>=', now())])
            ->withExists(['contratsMaintenance as a_contrat_proche_echeance' => fn ($query) => $query
                ->whereBetween('date_fin', [now(), now()->addDays(30)])]);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'raison_sociale' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where('raison_sociale', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['raison_sociale']), function (Builder $query) use ($search): void {
                $query->where('raison_sociale', 'like', $this->like($search['raison_sociale']));
            })
            ->unless(empty($search['ville']), function (Builder $query) use ($search): void {
                $query->where('ville', 'like', $this->like($search['ville']));
            })
            ->unless(empty($search['identifiant_connexion']), function (Builder $query) use ($search): void {
                $query->where('identifiant_connexion', 'like', $this->like($search['identifiant_connexion']));
            })
            // Filtres rapides (chips) de l'écran liste, en plus des champs du
            // formulaire de recherche avancée.
            ->unless(empty($search['a_renouveler']), function (Builder $query): void {
                $query->whereHas('contratsMaintenance', fn (Builder $query) => $query
                    ->whereBetween('date_fin', [now(), now()->addDays(30)]));
            })
            ->unless(empty($search['sans_contrat']), function (Builder $query): void {
                $query->whereDoesntHave('contratsMaintenance');
            });
    }
}
