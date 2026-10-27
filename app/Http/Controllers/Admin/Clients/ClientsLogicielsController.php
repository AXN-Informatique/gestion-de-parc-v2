<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\FamilleListe;
use App\Http\Listings\Clients\ClientsLogicielsArchivesListing;
use App\Http\Listings\Clients\ClientsLogicielsListing;
use App\Http\Requests\Admin\Clients\ClientLogicielRequest;
use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\Liste;
use App\Models\Logiciel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des licences logicielles d'un client
 * (legacy `clt_logiciel.php`).
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — le legacy forçait déjà `id_client_fk` au client de
 * session à la création. Pas de suppression : elle passait par une popup dédiée
 * (`clt_modif_logiciel_pop.php`, hors périmètre), la dépréciation passe désormais
 * par l'archivage (soft delete) comme sur les autres ressources clientes.
 *
 * Aucun chiffrement manuel ici : le cast `encrypted` du modèle chiffre les
 * commentaires AXN à l'assignation et les déchiffre à la lecture pour le support.
 *
 * L'installation d'une licence sur un poste ne se pilote pas depuis cet écran
 * mais depuis la fiche poste (PostesClientsLogicielsController) ; la fiche
 * licence se contente d'afficher les postes concernés.
 */
class ClientsLogicielsController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', ClientLogiciel::class);

        $request->session()->put('clients-logiciels-qs', $request->query());

        $listing = app(ClientsLogicielsListing::class, ['client' => $client]);

        // Indépendant de la recherche/pagination en cours : la synthèse porte
        // sur l'ensemble des licences du client, pas seulement la page affichée.
        $nombreLicencesTotal = $client->logiciels()->count();
        $nombreLicencesEnDepassement = $client->logiciels()->enDepassement()->count();
        $nombreLicencesJamaisInstallees = $client->logiciels()->jamaisInstallees()->count();

        return view('admin.clients.logiciels.list', $listing->viewData('clientsLogiciels', [
            'client' => $client,
            'typesLicence' => Liste::optionsPour(FamilleListe::TypeLicence),
            'nombreLicencesTotal' => $nombreLicencesTotal,
            'nombreLicencesEnDepassement' => $nombreLicencesEnDepassement,
            'nombreLicencesJamaisInstallees' => $nombreLicencesJamaisInstallees,
            'nombreLicencesConformes' => $nombreLicencesTotal - $nombreLicencesEnDepassement - $nombreLicencesJamaisInstallees,
            'licencesArchivees' => $client->logiciels()->onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des licences archivées du client.
     */
    public function archives(Client $client): View
    {
        Gate::authorize('viewAny', ClientLogiciel::class);

        $listing = app(ClientsLogicielsArchivesListing::class, ['client' => $client]);

        return view('admin.clients.logiciels.archives', $listing->viewData('clientsLogiciels', [
            'client' => $client,
            'typesLicence' => Liste::optionsPour(FamilleListe::TypeLicence),
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', ClientLogiciel::class);

        $clientLogiciel = new ClientLogiciel;

        return view('admin.clients.logiciels.create', [
            'client' => $client,
            'clientLogiciel' => $clientLogiciel,
        ] + $this->optionsDeSaisie($clientLogiciel));
    }

    public function store(Client $client, ClientLogicielRequest $request): RedirectResponse
    {
        Gate::authorize('create', ClientLogiciel::class);

        $clientLogiciel = $client->logiciels()->create($request->validated());

        notify()->success('La licence a été créée.');

        return redirect()->route('admin.clients.logiciels.edit', [$client, $clientLogiciel]);
    }

    public function edit(Client $client, ClientLogiciel $logiciel): View
    {
        Gate::authorize('update', $logiciel);

        $logiciel->load(['logiciel.editeur', 'postes.site']);

        return view('admin.clients.logiciels.edit', [
            'client' => $client,
            'clientLogiciel' => $logiciel,
        ] + $this->optionsDeSaisie($logiciel));
    }

    public function update(Client $client, ClientLogiciel $logiciel, ClientLogicielRequest $request): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->update($request->validated());

        notify()->success('La licence a été modifiée.');

        return redirect()->route('admin.clients.logiciels.edit', [$client, $logiciel]);
    }

    /**
     * Archivage d'une licence : elle disparaît des listes de saisie et de la
     * liste principale, sans être supprimée (soft delete).
     */
    public function archive(Client $client, ClientLogiciel $logiciel): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->delete();

        notify()->success('La licence a été archivée.');

        return back();
    }

    public function restore(Client $client, ClientLogiciel $logiciel): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->restore();

        notify()->success('La licence a été restaurée.');

        return back();
    }

    /**
     * Listes déroulantes du formulaire de licence.
     *
     * @return array<string, array<int, string>>
     */
    private function optionsDeSaisie(ClientLogiciel $clientLogiciel): array
    {
        return [
            'logiciels' => $this->logiciels($clientLogiciel->logiciel_id),
            'typesLicence' => Liste::optionsPour(FamilleListe::TypeLicence, $clientLogiciel->type_licence_id),
        ];
    }

    /**
     * Logiciels du catalogue proposés : les logiciels actifs (comportement du
     * legacy, `t08_actif = '1'`), plus celui déjà enregistré sur la fiche même
     * s'il a été désactivé depuis (RT-4d).
     *
     * @return array<int, string>
     */
    private function logiciels(?int $idCourant): array
    {
        return Logiciel::query()
            ->actifsOuCourant($idCourant)
            ->with('editeur')
            ->get()
            ->sortBy(fn (Logiciel $logiciel): string => $logiciel->libelleComplet())
            ->mapWithKeys(fn (Logiciel $logiciel): array => [
                $logiciel->getKey() => $logiciel->editeur !== null
                    ? $logiciel->nom.' — '.$logiciel->editeur->libelle
                    : $logiciel->nom,
            ])
            ->all();
    }
}
