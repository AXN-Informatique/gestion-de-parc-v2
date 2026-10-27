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
 * Listing des demandes d'intervention d'un client (legacy `clt_tache.php`,
 * bloc de recherche et listes « en cours » / « terminées »).
 *
 * Le client parent est imposé par la route : la requête est toujours scopée sur
 * lui, jamais sur le modèle global.
 *
 * La recherche reprend les trois filtres cumulables du legacy, qui étaient
 * mémorisés en session (`$_SESSION['titre-recherche']`,
 * `$_SESSION['description-recherche']`, `$_SESSION['compte-rendu-recherche']`) :
 * titre ou n° d'affaire, description de la demande, contenu des comptes-rendus.
 * La mémorisation en session est remplacée par la persistance de la query string
 * déjà en place dans le projet (`demandes-interventions-qs`).
 *
 * Le tri par défaut est la date de demande décroissante : le legacy affichait
 * d'abord les demandes en cours, les plus récentes en tête.
 *
 * Le nombre d'interventions n'est pas recompté ligne par ligne comme le legacy
 * (une requête par ligne affichée) mais agrégé en une seule requête.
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
            // Filtre rapide (chips) de l'écran liste, distinct du filtre par état
            // précis ci-dessus : réutilise DemandeIntervention::scopeEnCours()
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
