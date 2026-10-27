<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\UtilisateursArchivesListing;
use App\Http\Listings\Clients\UtilisateursListing;
use App\Http\Requests\Admin\Clients\UtilisateurRequest;
use App\Models\Client;
use App\Models\Utilisateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration de l'annuaire des utilisateurs d'un client
 * (legacy `clt_utilisateur.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, comme le
 * legacy l'imposait depuis la session. Pas de suppression : la dépréciation
 * passe par l'archivage (soft delete) et non plus par un indicateur `actif`. Un
 * utilisateur archivé reste rattaché aux postes qui le référencent (RT-4d), il
 * n'est simplement plus proposé à l'ajout.
 *
 * Aucun chiffrement manuel ici : les casts `encrypted` du modèle chiffrent les
 * identifiants de session et de messagerie à l'assignation, et les déchiffrent
 * à la lecture pour le support AXN.
 */
class UtilisateursController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', Utilisateur::class);

        $request->session()->put('clients-utilisateurs-qs', $request->query());

        $listing = app(UtilisateursListing::class, ['client' => $client]);

        return view('admin.clients.utilisateurs.list', $listing->viewData('utilisateurs', [
            'client' => $client,
            'utilisateursArchives' => $client->utilisateurs()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des utilisateurs archivés de l'annuaire du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', Utilisateur::class);

        $listing = app(UtilisateursArchivesListing::class, ['client' => $client]);

        return view('admin.clients.utilisateurs.archives', $listing->viewData('utilisateurs', [
            'client' => $client,
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', Utilisateur::class);

        return view('admin.clients.utilisateurs.create', [
            'client' => $client,
            'utilisateur' => new Utilisateur,
            'services' => $this->services($client, null),
        ]);
    }

    public function store(Client $client, UtilisateurRequest $request): RedirectResponse
    {
        Gate::authorize('create', Utilisateur::class);

        $utilisateur = $client->utilisateurs()->create($request->validated());

        notify()->success('L’utilisateur a été créé.');

        return redirect()->route('admin.clients.utilisateurs.edit', [$client, $utilisateur]);
    }

    public function edit(Client $client, Utilisateur $utilisateur): View
    {
        Gate::authorize('update', $utilisateur);

        return view('admin.clients.utilisateurs.edit', [
            'client' => $client,
            'utilisateur' => $utilisateur,
            'services' => $this->services($client, $utilisateur->service_id),
        ]);
    }

    public function update(Client $client, Utilisateur $utilisateur, UtilisateurRequest $request): RedirectResponse
    {
        Gate::authorize('update', $utilisateur);

        $utilisateur->update($request->validated());

        notify()->success('L’utilisateur a été modifié.');

        return redirect()->route('admin.clients.utilisateurs.edit', [$client, $utilisateur]);
    }

    /**
     * Archivage d'un utilisateur : il disparaît des listes de saisie et de la
     * liste principale, sans être supprimé (soft delete).
     */
    public function archive(Client $client, Utilisateur $utilisateur): RedirectResponse
    {
        Gate::authorize('update', $utilisateur);

        $utilisateur->delete();

        notify()->success('L’utilisateur a été archivé.');

        return back();
    }

    public function restore(Client $client, Utilisateur $utilisateur): RedirectResponse
    {
        Gate::authorize('update', $utilisateur);

        $utilisateur->restore();

        notify()->success('L’utilisateur a été restauré.');

        return back();
    }

    /**
     * Services du client proposés dans la liste déroulante : les services actifs,
     * plus celui déjà enregistré sur la fiche même s'il a été archivé depuis
     * (RT-4d).
     *
     * @return array<int, string>
     */
    private function services(Client $client, ?int $serviceCourantId): array
    {
        return $client->services()
            ->actifsOuCourant($serviceCourantId)
            ->orderBy('nom')
            ->pluck('nom', 'id')
            ->all();
    }
}
