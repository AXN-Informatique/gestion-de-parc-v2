<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ImprimantesArchivesListing;
use App\Http\Listings\Clients\ImprimantesListing;
use App\Http\Requests\Admin\Clients\ImprimanteRequest;
use App\Models\Client;
use App\Models\Imprimante;
use App\Models\ModeleImprimante;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des imprimantes installées chez un client
 * (legacy `clt_imprimante.php`).
 *
 * Ressource imbriquée : client imposé par la route. Pas de suppression : archivage
 * soft delete ; une imprimante archivée reste rattachée à ses postes (RT-4d) mais n'est
 * plus proposée. Création et modification en modale. Le cast `encrypted` gère les
 * commentaires AXN.
 * Gaps legacy : blocs « Demandes en cours » et « Interventions réalisées » (Phase 7),
 * bloc « Postes » via le pivot `postes_imprimantes` (Phase 3).
 */
class ImprimantesController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', Imprimante::class);

        $request->session()->put('clients-imprimantes-qs', $request->query());

        $listing = app(ImprimantesListing::class, ['client' => $client]);

        return view('admin.clients.imprimantes.list', $listing->viewData('imprimantes', [
            'client' => $client,
            // Instance vierge pour la modale de création.
            'imprimante' => new Imprimante,
            'sites' => $this->sites($client, null),
            'modelesImprimantes' => $this->modelesImprimantes(null),
            'imprimantesArchivees' => $client->imprimantes()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des imprimantes archivées du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', Imprimante::class);

        $listing = app(ImprimantesArchivesListing::class, ['client' => $client]);

        return view('admin.clients.imprimantes.archives', $listing->viewData('imprimantes', [
            'client' => $client,
            'sites' => $this->sites($client, null),
            'modelesImprimantes' => $this->modelesImprimantes(null),
        ]));
    }

    public function store(Client $client, ImprimanteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Imprimante::class);

        $client->imprimantes()->create($request->validated());

        notify()->success('L’imprimante a été créée.');

        return $this->retourListe($client);
    }

    public function update(Client $client, Imprimante $imprimante, ImprimanteRequest $request): RedirectResponse
    {
        Gate::authorize('update', $imprimante);

        $imprimante->update($request->validated());

        notify()->success('L’imprimante a été modifiée.');

        return $this->retourListe($client);
    }

    /**
     * Archivage d'une imprimante : retirée des listes de saisie et de la liste principale
     * (soft delete).
     */
    public function archive(Client $client, Imprimante $imprimante): RedirectResponse
    {
        Gate::authorize('update', $imprimante);

        $imprimante->delete();

        notify()->success('L’imprimante a été archivée.');

        return back();
    }

    public function restore(Client $client, Imprimante $imprimante): RedirectResponse
    {
        Gate::authorize('update', $imprimante);

        $imprimante->restore();

        notify()->success('L’imprimante a été restaurée.');

        return back();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(Client $client): RedirectResponse
    {
        return to_route(
            'admin.clients.imprimantes.list',
            array_merge(['client' => $client], session('clients-imprimantes-qs', [])),
        );
    }

    /**
     * Sites actifs du client, plus celui déjà enregistré même archivé (RT-4d).
     *
     * @return array<int, string>
     */
    private function sites(Client $client, ?int $siteCourantId): array
    {
        return $client->sites()
            ->actifsOuCourant($siteCourantId)
            ->orderBy('nom')
            ->pluck('nom', 'id')
            ->all();
    }

    /**
     * Modèles d'imprimantes actifs du référentiel, plus la valeur courante même
     * désactivée (RT-4d).
     *
     * @return array<int, string>
     */
    private function modelesImprimantes(?int $idCourant): array
    {
        return ModeleImprimante::query()
            ->actifsOuCourant($idCourant)
            ->with('marque')
            ->get()
            ->sortBy(fn (ModeleImprimante $modele): string => $modele->libelleComplet())
            ->mapWithKeys(fn (ModeleImprimante $modele): array => [$modele->getKey() => $modele->libelleComplet()])
            ->all();
    }
}
