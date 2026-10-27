<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\DemandeIntervention;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;

/**
 * Listing des demandes d'intervention du client connecté (portail self-service,
 * legacy `clt_tache.php` vu depuis un compte client).
 *
 * Même patron que App\Http\Listings\Clients\DemandesInterventionsListing (côté
 * AXN), à une différence près : le client n'est pas celui de la route, c'est
 * celui du garde `client` — il n'y a aucun paramètre `{client}` dans les URL du
 * portail, et donc aucune façon de demander les demandes d'un autre.
 *
 * Les deux listings restent distincts plutôt que mutualisés : celui-ci n'offre
 * pas les mêmes filtres (pas de recherche par n° de ticket, superflue quand le
 * n° est la première colonne d'une liste déjà courte) et n'a pas vocation à
 * suivre les évolutions du back-office.
 *
 * Tri par défaut : date de demande décroissante, comme côté AXN et comme le
 * legacy, qui affichait les demandes les plus récentes en tête.
 */
class DemandesInterventionsListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        DemandeIntervention $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->demandesInterventions()->getQuery()
            ->with(['etat', 'service', 'elementable'])
            ->withCount('interventions');
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'date_demande' => SortDirection::Desc,
        ];
    }

    /**
     * Recherche simple : titre ou n° d'affaire, comme le filtre legacy « Titre »
     * qui couvrait déjà ces deux colonnes d'un seul tenant.
     */
    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $query) use ($search): void {
            $query
                ->where('demandes_interventions.titre', 'like', $search)
                ->orWhere('demandes_interventions.numero_affaire', 'like', $search);
        });
    }

    /**
     * Filtres cumulables repris du legacy : titre/n° d'affaire, description,
     * contenu des comptes-rendus, plus l'état.
     *
     * Le filtre « en cours » du legacy (liste des demandes non terminées,
     * opposée à la liste des demandes terminées) n'est PAS reproduit : il
     * reposait sur une liste d'états codée en dur côté legacy, alors que la
     * famille `etat_tache` est un référentiel librement éditable dans
     * l'application cible (8 items aujourd'hui, dont « Terminé », « Annulé /
     * Refusé », « Annulé interne » et « Traité (en attente validation) », sans
     * `code` renseigné pour les reconnaître autrement que par leur libellé).
     * Le filtre par état, exposé ici comme côté AXN, couvre le même besoin sans
     * figer une interprétation du référentiel.
     */
    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['titre']), function (Builder $query) use ($search): void {
                $like = $this->like($search['titre']);

                $query->where(function (Builder $query) use ($like): void {
                    $query
                        ->where('demandes_interventions.titre', 'like', $like)
                        ->orWhere('demandes_interventions.numero_affaire', 'like', $like);
                });
            })
            ->unless(empty($search['description']), function (Builder $query) use ($search): void {
                $query->where('demandes_interventions.description', 'like', $this->like($search['description']));
            })
            // Filtre legacy « Compte-rendu » : la demande est retenue dès qu'une
            // de ses interventions contient les mots recherchés.
            ->unless(empty($search['compte_rendu']), function (Builder $query) use ($search): void {
                $like = $this->like($search['compte_rendu']);

                $query->whereHas('interventions', function (EloquentBuilder $query) use ($like): void {
                    $query->where('compte_rendu', 'like', $like);
                });
            })
            ->unless(empty($search['etat_id']), function (Builder $query) use ($search): void {
                $query->where('demandes_interventions.etat_id', $search['etat_id']);
            });
    }
}
