<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ClientsArchivesListing;
use App\Http\Listings\Clients\ClientsListing;
use App\Http\Requests\Admin\Clients\ClientRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Administration des fiches clients (legacy `clt.php`).
 *
 * Pas de suppression : la dépréciation passe par l'archivage (soft delete).
 * Archiver un client lui coupe l'accès extranet (le scope global d'archivage
 * s'applique à la recherche de LoginRequest).
 * Les mots de passe sont chiffrés par le cast `encrypted` du modèle ; un champ vide
 * en modification est simplement retiré pour conserver l'existant.
 */
class ClientsController
{
    public function list(ClientsListing $listing, Request $request): View
    {
        Gate::authorize('viewAny', Client::class);

        $request->session()->put('clients-qs', $request->query());

        return view('admin.clients.list', $listing->viewData('clients', [
            'clientsArchives' => Client::onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des clients archivés.
     */
    public function archives(ClientsArchivesListing $listing): View
    {
        Gate::authorize('viewAny', Client::class);

        return view('admin.clients.archives', $listing->viewData('clients'));
    }

    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('admin.clients.edit', [
            'historiqueRecent' => $this->historiqueRecent($client),
            'client' => $client,
            'intervenants' => $this->intervenants(),
            'services' => $client->services()->orderBy('nom')->get(),
            'sites' => $client->sites()->orderBy('nom')->get(),
            'nombreUtilisateurs' => $client->utilisateurs()->count(),
            'nombrePostes' => $client->postes()->count(),
            'nombrePostesActifs' => $client->postes()->actifs()->count(),
            'nombreImprimantes' => $client->imprimantes()->count(),
            'nombreImprimantesActives' => $client->imprimantes()->actifs()->count(),
            'nombreLogiciels' => $client->logiciels()->count(),
            'nombreLogicielsActifs' => $client->logiciels()->actifs()->count(),
            'nombreElementsReseau' => $client->elementsReseau()->count(),
            'nombreElementsReseauActifs' => $client->elementsReseau()->actifs()->count(),
            'elementsTelecom' => $client->elementsTelecom()->orderBy('libelle')->get(),
            'nombreElementsTelecom' => $client->elementsTelecom()->count(),
            // Pas de comptage « actives » ici : une procédure n'a pas de statut
            // actif/inactif côté legacy, seulement un flag de publication client.
            'nombreProcedures' => $client->procedures()->count(),
            'nombreProceduresVisibles' => $client->procedures()->where('visible_client', true)->count(),
            // Pas de comptage « actives » : les demandes n'ont pas de statut actif mais un
            // `etat_id`. Second décompte : demandes sans état, les « en cours » du legacy
            // (état NULL ou hors des trois états de clôture).
            'nombreDemandesInterventions' => $client->demandesInterventions()->count(),
            // Aperçu déroulant de l'onglet « Support » : les 10 dernières demandes.
            'dernieresDemandesInterventions' => $client->demandesInterventions()
                ->with([
                    'etat',
                    'service',
                    'elementable',
                    // Les 3 derniers comptes-rendus par demande (limite par parent).
                    'interventions' => fn ($query) => $query
                        ->orderByDesc('date_realisation')
                        ->orderByDesc('id')
                        ->limit(3)
                        ->with('intervenants.intervenant'),
                ])
                ->withCount('interventions')
                ->orderByDesc('date_demande')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
            'nombreDemandesInterventionsEnCours' => $client->demandesInterventions()->enCours()->count(),
            'tempsTotalDemandesInterventions' => (int) $client->demandesInterventions()->sum('duree_totale_minutes'),
            'nombreDemandesInterventionsSansEtat' => $client->demandesInterventions()->whereNull('etat_id')->count(),
            // Pas de comptage « actifs » : la fin de vie d'un contrat passe par `etat_id` et
            // la date de fin. Second décompte : contrats couvrant la date du jour.
            'nombreContratsMaintenance' => $client->contratsMaintenance()->count(),
            'nombreContratsMaintenanceEnCours' => $client->contratsMaintenance()->enCours()->count(),
            // Aperçu déroulant de l'onglet « Support » : les contrats actifs
            // seulement (la liste complète reste derrière le lien du bloc).
            'contratsMaintenanceActifs' => $client->contratsMaintenance()
                ->enCours()
                ->with(['type', 'etat', 'periodicite', 'paiement'])
                ->withCount('sites')
                ->orderBy('date_fin')
                ->get(),
            'nombreObjetsCompteRendu' => $client->objetsCompteRendu()->count(),
            'nombreObjetsCompteRenduActifs' => $client->objetsCompteRendu()->actifs()->count(),
        ]);
    }

    public function update(Client $client, ClientRequest $request): RedirectResponse
    {
        Gate::authorize('update', $client);

        $client->update($this->donnees($request));

        notify()->success('Le client a été modifié.');

        return to_route('admin.clients.edit', $client);
    }

    /**
     * Archivage d'un client : il disparaît de la liste principale et perd l'accès
     * à l'extranet, sans être supprimé (soft delete).
     */
    public function archive(Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $client->delete();

        notify()->success('Le client a été archivé.');

        return back();
    }

    public function restore(Client $client): RedirectResponse
    {
        Gate::authorize('update', $client);

        $client->restore();

        notify()->success('Le client a été restauré.');

        return back();
    }

    /**
     * Données validées, débarrassées des mots de passe laissés vides.
     *
     * @return array<string, mixed>
     */
    private function donnees(ClientRequest $request): array
    {
        $donnees = $request->validated();

        foreach (['mot_de_passe', 'mot_de_passe_administrateur'] as $champ) {
            if (! $request->filled($champ)) {
                $donnees = Arr::except($donnees, $champ);
            }
        }

        return $donnees;
    }

    /**
     * Derniers événements du client (demandes créées, contrats ajoutés) pour le
     * bloc « Historique récent » : deux requêtes fusionnées et triées en PHP.
     *
     * @return Collection<int, array{date: Carbon, label: string, route: string}>
     */
    private function historiqueRecent(Client $client): Collection
    {
        $demandes = $client->demandesInterventions()
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn ($demande): array => [
                'date' => $demande->created_at,
                'label' => 'Demande d’intervention créée — '.($demande->titre ?: $demande->objet),
                'route' => route('admin.clients.demandes-interventions.edit', [$client, $demande]),
            ]);

        $contrats = $client->contratsMaintenance()
            ->latest()
            ->limit(2)
            ->get()
            ->map(fn ($contrat): array => [
                'date' => $contrat->created_at,
                'label' => 'Contrat de maintenance ajouté — '.($contrat->intitule ?: $contrat->numero_contrat),
                'route' => route('admin.clients.contrats-maintenance.edit', [$client, $contrat]),
            ]);

        // `toBase()` : à vide, `map()` renvoie une collection Eloquent dont `merge()`
        // appelle `getKey()` sur des tableaux (500 pour un client sans demande).
        return $demandes->toBase()->merge($contrats->toBase())->sortByDesc('date')->take(5)->values();
    }

    /**
     * Intervenants AXN sélectionnables comme validateur de la gestion de parc.
     *
     * @return array<int, string>
     */
    private function intervenants(): array
    {
        return User::query()
            ->orderBy('lastname')
            ->orderBy('firstname')
            ->get()
            ->pluck('name', 'id')
            ->all();
    }
}
