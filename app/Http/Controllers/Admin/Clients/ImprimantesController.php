<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ImprimantesArchivesListing;
use App\Http\Listings\Clients\ImprimantesListing;
use App\Http\Requests\Admin\Clients\ImprimanteRequest;
use App\Models\Client;
use App\Models\Imprimante;
use App\Models\ModeleImprimante;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des imprimantes installées chez un client
 * (legacy `clt_imprimante.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — comme le legacy l'imposait depuis la session.
 * Pas de suppression : la dépréciation passe par l'archivage (soft delete) et non
 * plus par un indicateur `actif`. Une imprimante archivée reste rattachée aux
 * postes qui la référencent (RT-4d), elle n'est plus proposée à l'ajout.
 *
 * Aucun chiffrement manuel ici : le cast `encrypted` du modèle chiffre les
 * commentaires AXN à l'assignation et les déchiffre à la lecture pour le support.
 *
 * Gaps assumés par rapport au legacy, à rebrancher plus tard : les blocs
 * « Demandes d'intervention en cours » et « Interventions réalisées » relèvent de
 * la Phase 7 (domaine non migré), le bloc « Postes sur lesquels cette imprimante
 * est installée » du pivot poste ↔ imprimante réservé en Phase 3
 * (`postes_imprimantes`).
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

    public function create(Client $client): View
    {
        Gate::authorize('create', Imprimante::class);

        $imprimante = new Imprimante;

        return view('admin.clients.imprimantes.create', [
            'client' => $client,
            'imprimante' => $imprimante,
        ] + $this->optionsDeSaisie($client, $imprimante));
    }

    public function store(Client $client, ImprimanteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Imprimante::class);

        $imprimante = $client->imprimantes()->create($request->validated());

        notify()->success('L’imprimante a été créée.');

        return redirect()->route('admin.clients.imprimantes.edit', [$client, $imprimante]);
    }

    public function edit(Client $client, Imprimante $imprimante): View
    {
        Gate::authorize('update', $imprimante);

        return view('admin.clients.imprimantes.edit', [
            'client' => $client,
            'imprimante' => $imprimante,
        ] + $this->optionsDeSaisie($client, $imprimante));
    }

    public function update(Client $client, Imprimante $imprimante, ImprimanteRequest $request): RedirectResponse
    {
        Gate::authorize('update', $imprimante);

        $imprimante->update($request->validated());

        notify()->success('L’imprimante a été modifiée.');

        return redirect()->route('admin.clients.imprimantes.edit', [$client, $imprimante]);
    }

    /**
     * Archivage d'une imprimante : elle disparaît des listes de saisie et de la
     * liste principale, sans être supprimée (soft delete).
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
     * Listes déroulantes du formulaire de fiche imprimante.
     *
     * @return array<string, array<int, string>>
     */
    private function optionsDeSaisie(Client $client, Imprimante $imprimante): array
    {
        return [
            'sites' => $this->sites($client, $imprimante->site_id),
            'modelesImprimantes' => $this->modelesImprimantes($imprimante->modele_imprimante_id),
        ];
    }

    /**
     * Sites du client proposés dans la liste déroulante : les sites actifs, plus
     * celui déjà enregistré sur la fiche même s'il a été archivé depuis (RT-4d).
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
     * Modèles d'imprimantes du référentiel : items actifs, plus la valeur
     * courante même si elle est désactivée (RT-4d).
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
