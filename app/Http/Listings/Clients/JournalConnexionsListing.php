<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use Axn\AuthenticationLogs\Models\AuthenticationLog;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Journal des connexions à l'extranet client (legacy `suivi_clients_csv.php`).
 * Source : `authentication_logs` (axn/laravel-authentication-logs, trait AuthenticationLoggable sur App\Models\Client), pas la table `logs` legacy (schéma `parc_preprod` codé en dur).
 * Seules les lignes du guard `client` sont listées, pas celles des intervenants AXN.
 */
class JournalConnexionsListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        AuthenticationLog $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->model->newQuery()
            ->select([
                'authentication_logs.*',
                'clients.raison_sociale as client_raison_sociale',
                // `clients` porte aussi une colonne `identifiant_connexion` : sans cet alias, le tri
                // sur nom non qualifié serait ambigu pour MySQL.
                'authentication_logs.identifiant_connexion as identifiant_utilise',
            ])
            ->where('authentication_logs.authenticatable_type', Client::class)
            ->join('clients', 'clients.id', '=', 'authentication_logs.authenticatable_id');
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        // Connexions les plus récentes d'abord (« qui s'est connecté dernièrement ? »),
        // là où le legacy triait du plus ancien au plus récent.
        return [
            'login_at' => SortDirection::Desc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('clients.raison_sociale', 'like', $search)
            ->orWhere('authentication_logs.identifiant_connexion', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['raison_sociale']), function (Builder $query) use ($search): void {
                $query->where('clients.raison_sociale', 'like', $this->like($search['raison_sociale']));
            })
            ->unless(empty($search['identifiant_connexion']), function (Builder $query) use ($search): void {
                $query->where('authentication_logs.identifiant_connexion', 'like', $this->like($search['identifiant_connexion']));
            })
            ->unless(empty($search['ip_address']), function (Builder $query) use ($search): void {
                $query->where('authentication_logs.ip_address', 'like', $this->like($search['ip_address']));
            })
            ->unless(empty($search['login_at_du']), function (Builder $query) use ($search): void {
                $query->whereDate('authentication_logs.login_at', '>=', $search['login_at_du']);
            })
            ->unless(empty($search['login_at_au']), function (Builder $query) use ($search): void {
                $query->whereDate('authentication_logs.login_at', '<=', $search['login_at_au']);
            });
    }
}
