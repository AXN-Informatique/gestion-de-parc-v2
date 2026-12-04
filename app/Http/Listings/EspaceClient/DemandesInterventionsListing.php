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
 * Listing des demandes d'intervention du client connecté (portail, legacy `clt_tache.php` côté client).
 * Même patron que App\Http\Listings\Clients\DemandesInterventionsListing, mais le client vient du garde `client` (pas de `{client}` dans les URL).
 * Listings distincts : pas de recherche par n° de ticket ici, et pas de suivi des évolutions du back-office.
 * Tri par défaut : date de demande décroissante, comme côté AXN et legacy.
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
     * Recherche simple : titre ou n° d'affaire (le filtre legacy « Titre » couvrait les deux).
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
     * Filtres cumulables du legacy : titre/n° d'affaire, description, contenu des comptes-rendus, plus l'état.
     * Le filtre « en cours » du legacy n'est PAS reproduit : il reposait sur une liste d'états codée en dur, alors que `etat_tache` est un référentiel éditable sans `code` pour reconnaître « Terminé », « Annulé / Refusé », etc. Le filtre par état couvre le besoin.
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
