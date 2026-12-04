<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ClientsLogicielsArchivesListing;
use App\Http\Listings\Clients\ClientsLogicielsListing;
use App\Http\Requests\Admin\Clients\ClientLogicielRequest;
use App\Models\Client;
use App\Models\ClientLogiciel;
use App\Models\Logiciel;
use App\Models\TypeLicence;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des licences logicielles d'un client
 * (legacy `clt_logiciel.php`).
 *
 * Ressource imbriquée : le client est imposé par la route. Pas de suppression
 * (popup legacy `clt_modif_logiciel_pop.php` hors périmètre) : archivage soft delete.
 * Le cast `encrypted` du modèle gère les commentaires AXN. Création et
 * modification en modale. L'installation sur un poste se pilote depuis la fiche
 * poste (PostesClientsLogicielsController).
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
            'typesLicence' => TypeLicence::options(),
            // Instance vierge pour la modale de création ; les logiciels actifs
            // sont calculés une fois pour toutes les modales (la modale d'une
            // licence ajoute elle-même son logiciel s'il a été désactivé).
            'clientLogiciel' => new ClientLogiciel,
            'logiciels' => $this->logiciels(null),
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
            'typesLicence' => TypeLicence::options(),
        ]));
    }

    public function store(Client $client, ClientLogicielRequest $request): RedirectResponse
    {
        Gate::authorize('create', ClientLogiciel::class);

        $client->logiciels()->create($request->validated());

        notify()->success('La licence a été créée.');

        return $this->retourListe($client);
    }

    public function update(Client $client, ClientLogiciel $logiciel, ClientLogicielRequest $request): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->update($request->validated());

        notify()->success('La licence a été modifiée.');

        return $this->retourListe($client);
    }

    /**
     * Archivage d'une licence : retirée des listes de saisie et de la liste principale
     * (soft delete).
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
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(Client $client): RedirectResponse
    {
        return to_route(
            'admin.clients.logiciels.list',
            array_merge(['client' => $client], session('clients-logiciels-qs', [])),
        );
    }

    /**
     * Logiciels actifs du catalogue (legacy `t08_actif = '1'`), plus celui déjà
     * enregistré sur la fiche même désactivé (RT-4d).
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
