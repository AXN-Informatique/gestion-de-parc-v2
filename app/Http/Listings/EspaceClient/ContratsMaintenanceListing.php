<?php

declare(strict_types=1);

namespace App\Http\Listings\EspaceClient;

use App\Http\Listings\Concerns\IgnoreInvalidSortParams;
use App\Models\Client;
use App\Models\ContratMaintenance;
use Axn\SearchHelpers\Listing;
use Axn\SearchHelpers\SortDirection;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Listing des contrats de maintenance du client connecté (portail self-service).
 * **Sans équivalent legacy** (`tache_lst.php` reçoit un `id_cm` connu) : ajouté pour rendre la fiche atteignable et rester homogène avec les autres lots (liste + fiche).
 * Volontairement pauvre : numéro, intitulé, période, état ; les champs réservés à AXN (plafonnement) n'y figurent pas.
 * Même patron que App\Http\Listings\Clients\ContratsMaintenanceListing, mais le client vient du garde `client`, pas de la route.
 */
class ContratsMaintenanceListing extends Listing
{
    use IgnoreInvalidSortParams;

    public function __construct(
        private readonly Client $client,
        ContratMaintenance $model,
        Request $request,
    ) {
        $this->model = $model;
        $this->request = $request;

        $this->setDefaultPerPage(50);
    }

    public function buildQuery(array $params = []): Builder
    {
        return $this->client->contratsMaintenance()->getQuery()->with('etat');
    }

    /**
     * @return array<string, SortDirection>
     */
    protected function defaultSortParams(): array
    {
        // Contrats les plus récents d'abord (un client en a plusieurs générations).
        return [
            'date_debut' => SortDirection::Desc,
        ];
    }

    protected function applySimpleSearch(Builder $query, string $search): void
    {
        $query
            ->where('numero_contrat', 'like', $search)
            ->orWhere('intitule', 'like', $search);
    }

    protected function applyAdvancedSearch(Builder $query, array $search): void
    {
        $query
            ->unless(empty($search['numero_contrat']), function (Builder $query) use ($search): void {
                $query->where('numero_contrat', 'like', $this->like($search['numero_contrat']));
            })
            ->unless(empty($search['intitule']), function (Builder $query) use ($search): void {
                $query->where('intitule', 'like', $this->like($search['intitule']));
            });
    }
}
