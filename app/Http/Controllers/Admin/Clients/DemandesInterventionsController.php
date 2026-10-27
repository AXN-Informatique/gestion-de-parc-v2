<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Enums\FamilleListe;
use App\Http\Listings\Clients\DemandesInterventionsListing;
use App\Http\Requests\Admin\Clients\DemandeInterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Models\Liste;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Demandes d'intervention (« tâches ») d'un client, legacy `clt_tache.php`.
 *
 * Ressource imbriquée : le client est toujours imposé par la route, jamais
 * choisi dans le formulaire — le legacy redirigeait d'ailleurs un intervenant
 * AXN vers `index.php?connect_client=…` s'il arrivait sans contexte client.
 *
 * Pas de `destroy` ni de `enable`/`disable` : le legacy ne supprime jamais une
 * demande et n'a pas de notion d'actif sur cette entité — son cycle de vie passe
 * uniquement par `etat_id` (Terminé, Annulé/Refusé, Annulé interne).
 *
 * **Écarts assumés, documentés plutôt qu'improvisés :**
 * - La numérotation `numero_ticket_client` reste calculée côté serveur (MAX+1
 *   par client, comme le legacy) et non saisie. Elle reste exposée à une
 *   situation de course sous forte concurrence, exactement comme le legacy ;
 *   l'index unique `(client_id, numero_ticket_client)` transforme toutefois le
 *   doublon silencieux en erreur franche.
 * - `validee_par_administrateur` est en lecture seule ici (2026-09-23) : le
 *   legacy ne la modifie jamais depuis l'écran AXN (`clt_tache.php`), seul le
 *   portail client l'écrit (`EspaceClient\DemandeInterventionRequest`). Un
 *   formulaire admin qui l'aurait rendue éditable écraserait silencieusement
 *   la validation du client à chaque enregistrement.
 * - Le mail de notification à la création/mise à jour (`SendMailTache2`) et le
 *   recalcul de synthèse du contrat de maintenance (`calcul_synthese_contrat`)
 *   relèvent respectivement des Phases 10 et 8, dont les briques n'existent pas
 *   encore.
 */
class DemandesInterventionsController
{
    public function list(Client $client, Request $request): View
    {
        Gate::authorize('viewAny', DemandeIntervention::class);

        $request->session()->put('demandes-interventions-qs', $request->query());

        $listing = app(DemandesInterventionsListing::class, ['client' => $client]);

        return view('admin.clients.demandes-interventions.list', $listing->viewData('demandes', [
            'client' => $client,
            'etats' => Liste::optionsPour(FamilleListe::EtatTache),
        ]));
    }

    public function create(Client $client): View
    {
        Gate::authorize('create', DemandeIntervention::class);

        return view('admin.clients.demandes-interventions.create', array_merge(
            $this->donneesFormulaire($client),
            [
                // Valeurs par défaut du legacy à la création (`clt_tache.php`,
                // radio « Mineur » coché et date du jour pré-remplie) :
                // reprises ici, sans effet une fois la demande enregistrée.
                'demande' => new DemandeIntervention([
                    'objet' => 'Mineur',
                    'date_demande' => now()->toDateString(),
                ]),
            ],
        ));
    }

    public function store(Client $client, DemandeInterventionRequest $request): RedirectResponse
    {
        Gate::authorize('create', DemandeIntervention::class);

        $donnees = $request->validated();

        // Numérotation incrémentale par client (legacy : MAX+1 sur les demandes
        // du client, ou 1 si aucune) — partagée avec le portail client.
        $donnees['numero_ticket_client'] = DemandeIntervention::prochainNumeroPour($client);

        $demande = $client->demandesInterventions()->create($donnees);

        notify()->success('La demande d’intervention a été créée.');

        return redirect()->route('admin.clients.demandes-interventions.edit', [$client, $demande]);
    }

    public function edit(Client $client, DemandeIntervention $demande): View
    {
        Gate::authorize('update', $demande);

        return view('admin.clients.demandes-interventions.edit', array_merge(
            $this->donneesFormulaire($client, $demande),
            [
                'demande' => $demande,
                'interventions' => $demande->interventions()
                    ->with('intervenants')
                    ->orderBy('numero_sequence')
                    ->get(),
                'fichiers' => $demande->fichiersJoints(),
            ],
        ));
    }

    public function update(
        Client $client,
        DemandeIntervention $demande,
        DemandeInterventionRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $demande);

        $demande->update($request->validated());

        notify()->success('La demande d’intervention a été modifiée.');

        return redirect()->route('admin.clients.demandes-interventions.edit', [$client, $demande]);
    }

    /**
     * Listes de saisie communes à la création et à la modification.
     *
     * Toutes sont filtrées sur le client de la route : le legacy le faisait déjà
     * via `$SQL_WhereClient` (isolation multi-client), et
     * DemandeInterventionRequest le revérifie côté validation.
     *
     * @return array<string, mixed>
     */
    private function donneesFormulaire(Client $client, ?DemandeIntervention $demande = null): array
    {
        // Élément déjà enregistré sur la demande : il reste proposé dans sa
        // liste même s'il a été archivé depuis (RT-4d), faute de quoi rouvrir
        // une demande ancienne effacerait silencieusement le matériel concerné.
        $courant = fn (string $type): ?int => $demande?->elementable_type === $type
            ? $demande->elementable_id
            : null;

        return [
            'client' => $client,
            // Un service archivé depuis reste proposé tant qu'il est la valeur
            // courante de la demande (RT-4d), faute de quoi rouvrir une
            // demande ancienne effacerait silencieusement son service.
            'services' => $client->services()->actifsOuCourant($demande?->service_id)->orderBy('nom')->pluck('nom', 'id')->all(),
            'etats' => Liste::optionsPour(FamilleListe::EtatTache),
            // Les quatre familles d'éléments sur lesquelles une demande peut
            // porter, chacune sous son nom de classe : c'est la valeur attendue
            // par `elementable_type` (pas de morphMap dans ce projet).
            'elements' => [
                Poste::class => [
                    'libelle' => 'Poste',
                    'options' => $client->postes()
                        ->actifsOuCourant($courant(Poste::class))
                        ->orderBy('nom')
                        ->pluck('nom', 'id')
                        ->all(),
                ],
                Imprimante::class => [
                    'libelle' => 'Imprimante',
                    'options' => $client->imprimantes()
                        ->actifsOuCourant($courant(Imprimante::class))
                        ->orderBy('nom')
                        ->pluck('nom', 'id')
                        ->all(),
                ],
                ElementReseau::class => [
                    'libelle' => 'Élément réseau',
                    'options' => $client->elementsReseau()
                        ->actifsOuCourant($courant(ElementReseau::class))
                        ->orderBy('libelle')
                        ->pluck('libelle', 'id')
                        ->all(),
                ],
                ElementTelecom::class => [
                    'libelle' => 'Élément télécom',
                    'options' => $client->elementsTelecom()
                        ->actifsOuCourant($courant(ElementTelecom::class))
                        ->orderBy('libelle')
                        ->pluck('libelle', 'id')
                        ->all(),
                ],
            ],
        ];
    }
}
