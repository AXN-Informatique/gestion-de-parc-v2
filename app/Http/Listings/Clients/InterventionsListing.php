<?php

declare(strict_types=1);

namespace App\Http\Listings\Clients;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des comptes-rendus d'une demande d'intervention
 * (legacy `clt_tache.php`, boucle sur les interventions de la demande).
 *
 * La demande parente est imposée par la route : la requête est toujours scopée
 * sur elle, jamais sur le modèle global — et la demande est elle-même scopée sur
 * son client par le binding imbriqué.
 *
 * Les intervenants sont préchargés : ils alimentent
 * Intervention::dureeTotaleMinutes(), qui parcourt la relation. Sans ce
 * préchargement, l'affichage de la durée déclencherait une requête par ligne.
 */
class InterventionsListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly DemandeIntervention $demande,
        Intervention $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->demande->interventions()->getQuery()
            ->with(['intervenants', 'objetCompteRendu', 'site']);
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        return [
            'numero_sequence' => SortDirection::Asc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query->where('interventions.compte_rendu', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['compte_rendu']), function (Builder $query) use ($search): void {
                $query->where('interventions.compte_rendu', 'like', $this->like($search['compte_rendu']));
            })
            ->unless(empty($search['sujet']), function (Builder $query) use ($search): void {
                $query->where('interventions.sujet', 'like', $this->like($search['sujet']));
            });
    }
}
