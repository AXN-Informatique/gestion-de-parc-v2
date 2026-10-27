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
 *
 * La source est `authentication_logs`, alimentée par
 * axn/laravel-authentication-logs dès qu'un client se connecte (cf. le trait
 * AuthenticationLoggable branché sur App\Models\Client). La table `logs` du
 * legacy n'est pas reprise : elle était lue sur un schéma `parc_preprod` codé en
 * dur, donc sur les données d'un autre environnement que celui qui exécutait la
 * page.
 *
 * Seules les lignes du guard `client` sont listées : celles des intervenants AXN
 * (guard par défaut) relèvent de leur propre profil et des outils du package,
 * pas du suivi des accès clients.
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
                // `clients` porte elle aussi une colonne `identifiant_connexion` :
                // sans cet alias, un tri sur cette colonne serait ambigu pour
                // MySQL (le tri du listing s'applique sur un nom non qualifié).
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
        // Les connexions les plus récentes d'abord : c'est la question posée à
        // ce journal (« qui s'est connecté dernièrement ? »), là où le legacy
        // triait du plus ancien au plus récent sur un dump intégral.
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
