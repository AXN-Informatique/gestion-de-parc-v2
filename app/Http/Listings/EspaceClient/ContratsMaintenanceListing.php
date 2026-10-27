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
 *
 * **Cette liste n'a pas d'équivalent legacy.** `tache_lst.php` est atteint avec
 * un `id_cm` déjà connu, depuis un lien externe hors du périmètre self-service :
 * le legacy n'offre aucun écran listant les contrats d'un client côté client. La
 * liste est ajoutée ici pour que la fiche soit atteignable depuis le portail et
 * pour rester homogène avec les Lots 2, 3 et 4 (toujours un couple liste+fiche) —
 * écart d'UX assumé, documenté dans le plan du Lot 5.
 *
 * Elle reste volontairement pauvre : numéro de contrat, intitulé, période, état.
 * Les champs réservés à AXN dans le legacy (plafonnement notamment) n'y figurent
 * pas, pas plus que sur la fiche.
 *
 * Même patron que App\Http\Listings\Clients\ContratsMaintenanceListing (côté
 * AXN), au client près : il vient du garde `client`, pas de la route — il n'y a
 * aucun paramètre `{client}` dans les URL du portail.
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
        // Les contrats les plus récents d'abord : c'est l'entrée naturelle sur
        // un client qui en a plusieurs générations successives.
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
