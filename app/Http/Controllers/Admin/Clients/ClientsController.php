<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\ClientsArchivesListing;
use App\Http\Listings\Clients\ClientsListing;
use App\Http\Requests\Admin\Clients\ClientRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration des fiches clients (legacy `clt.php`).
 *
 * Pas de suppression : le legacy n'en a jamais proposé sur cette entité, la
 * dépréciation passe par l'archivage (soft delete) et non plus par un
 * indicateur `actif`.
 *
 * Conséquence côté extranet : la recherche d'identifiants de
 * App\Http\Requests\EspaceClient\LoginRequest passe par `Client::query()`, donc
 * par le scope global d'archivage — archiver un client lui coupe l'accès à
 * l'extranet.
 *
 * Les mots de passe des deux comptes extranet ne sont jamais hashés ici : le
 * cast `hashed` du modèle s'en charge à l'assignation. Le contrôleur se contente
 * de retirer des données un champ laissé vide en modification, pour conserver le
 * mot de passe en place.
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

    public function create(): View
    {
        Gate::authorize('create', Client::class);

        return view('admin.clients.create', [
            'client' => new Client,
            'intervenants' => $this->intervenants(),
        ]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Gate::authorize('create', Client::class);

        $donnees = $this->donnees($request);

        // Le legacy fixait la date de création au jour de l'insertion, puis
        // l'affichait en lecture seule : comportement conservé.
        $donnees['date_creation'] = now()->toDateString();

        $client = Client::create($donnees);

        notify()->success('Le client a été créé.');

        return redirect()->route('admin.clients.edit', $client);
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
            'nombreElementsTelecom' => $client->elementsTelecom()->count(),
            'nombreElementsTelecomActifs' => $client->elementsTelecom()->actifs()->count(),
            // Pas de comptage « actives » ici : une procédure n'a pas de statut
            // actif/inactif côté legacy, seulement un flag de publication client.
            'nombreProcedures' => $client->procedures()->count(),
            'nombreProceduresVisibles' => $client->procedures()->where('visible_client', true)->count(),
            // Pas de comptage « actives » sur les demandes d'intervention : elles
            // n'ont pas de statut actif/inactif mais un état (`etat_id`). Le
            // second décompte est celui des demandes encore sans état — les
            // « en cours » au sens du legacy, qui filtrait sur état NULL ou hors
            // des trois états de clôture.
            'nombreDemandesInterventions' => $client->demandesInterventions()->count(),
            'nombreDemandesInterventionsSansEtat' => $client->demandesInterventions()->whereNull('etat_id')->count(),
            // Pas de comptage « actifs » sur les contrats de maintenance : ils
            // n'ont pas de statut actif/inactif, leur fin de vie passe par
            // `etat_id` et par la date de fin. Le second décompte est donc celui
            // des contrats couvrant la date du jour.
            'nombreContratsMaintenance' => $client->contratsMaintenance()->count(),
            'nombreContratsMaintenanceEnCours' => $client->contratsMaintenance()
                ->whereDate('date_debut', '<=', now())
                ->whereDate('date_fin', '>=', now())
                ->count(),
            'nombreObjetsCompteRendu' => $client->objetsCompteRendu()->count(),
            'nombreObjetsCompteRenduActifs' => $client->objetsCompteRendu()->actifs()->count(),
        ]);
    }

    public function update(Client $client, ClientRequest $request): RedirectResponse
    {
        Gate::authorize('update', $client);

        $client->update($this->donnees($request));

        notify()->success('Le client a été modifié.');

        return redirect()->route('admin.clients.edit', $client);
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
     * Derniers événements du client, tous types confondus (demandes
     * d'intervention créées, contrats de maintenance ajoutés), pour le bloc
     * « Historique récent » de la fiche client.
     *
     * Pas de journal d'activité générique dans ce projet : deux requêtes
     * ciblées, fusionnées et triées en PHP plutôt qu'une table dédiée pour
     * un simple aperçu de 5 lignes.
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

        return $demandes->merge($contrats)->sortByDesc('date')->take(5)->values();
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
