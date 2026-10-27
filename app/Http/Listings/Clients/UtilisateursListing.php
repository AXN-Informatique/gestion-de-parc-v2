<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\Utilisateur;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing de l'annuaire des utilisateurs d'un client
 * (legacy `clt_utilisateur.php`, liste filtrée par `$SQL_WhereClient`, actifs
 * d'abord puis tri par nom).
 *
 * Les mots de passe de session/messagerie et les autres champs annuaire
 * (alias, redirections, commentaires) sont chiffrés en base (cast `encrypted`)
 * et volontairement pas recherchables : un LIKE SQL sur une colonne chiffrée ne
 * peut rien donner. `identifiant_session`/`identifiant_messagerie` restent en
 * texte simple (jamais chiffrés côté legacy non plus) mais ne sont pas non plus
 * inclus dans la recherche ici, la fiche utilisateur suffisant à les consulter.
 */
class UtilisateursListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        Utilisateur $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->utilisateurs()->getQuery()->with('service');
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
            ->orWhere('prenom', 'like', $search)
            ->orWhere('email', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['nom']), function (Builder $query) use ($search): void {
                $query->where('nom', 'like', $this->like($search['nom']));
            })
            ->unless(empty($search['prenom']), function (Builder $query) use ($search): void {
                $query->where('prenom', 'like', $this->like($search['prenom']));
            })
            ->unless(empty($search['email']), function (Builder $query) use ($search): void {
                $query->where('email', 'like', $this->like($search['email']));
            });
    }
}
