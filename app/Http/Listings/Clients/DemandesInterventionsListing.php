<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\DemandeIntervention;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;

/**
 * Listing des demandes d'intervention d'un client (legacy `clt_tache.php`), toujours scopé sur le client de la route.
 * Trois filtres cumulables du legacy (mémorisés en `$_SESSION`, remplacés par la query string `demandes-interventions-qs`) : titre ou n° d'affaire, description, contenu des comptes-rendus.
 * Tri par défaut : date de demande décroissante. Le nombre d'interventions est agrégé en une requête (le legacy : une par ligne).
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
            })
            // Filtre rapide (chips), distinct du filtre par état : réutilise DemandeIntervention::enCours()
            // pour ne pas dupliquer la définition d'un état « terminal ».
            ->unless(empty($search['groupe']), function (Builder $query) use ($search): void {
                match ($search['groupe']) {
                    'en_cours' => $query->enCours(),
                    'terminees' => $query->whereNot(fn (Builder $query) => $query->enCours()),
                    default => null,
                };
            })
            ->unless(empty($search['numero_ticket_client']), function (Builder $query) use ($search): void {
                $query->where('demandes_interventions.numero_ticket_client', $search['numero_ticket_client']);
            });
    }
}
