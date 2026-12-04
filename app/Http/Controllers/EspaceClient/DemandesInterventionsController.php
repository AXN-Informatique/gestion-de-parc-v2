<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\DemandesInterventionsListing;
use App\Http\Requests\EspaceClient\DemandeInterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\EtatTache;
use App\Models\Imprimante;
use App\Models\Poste;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Demandes d'intervention du client connecté (legacy `clt_tache.php`, niveau 4 « Utilisateur-Client »), pendant de Admin\Clients\DemandesInterventionsController.
 * Pas de `{client}` dans les URL (garde `client`), appartenance vérifiée par la policy via `Gate::forUser()` (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 * Champs réduits : ni état, ni demandeur AXN, ni validation, absents du FormRequest donc ignorés même sur POST forgé.
 * Validation à trois états (legacy `validation_adm_client` 0/1/2) : `NULL` non lue, `true` validée, `false` refusée (+ « Annulé interne » si AXN n'a pas posé d'état). Seulement chez un client « complexe » (`clients.est_complexe`) ; sinon validée d'office.
 * Non repris : remise à « non lue » après modification par un simple utilisateur ; mail `SendMailTache2` (chantier notifications).
 * `created_by`/`updated_by` restent NULL : eloquent-authorable lit le garde `web`, et un client n'est pas un `users.id`.
 */
class DemandesInterventionsController
{
    use PortailClient;

    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', DemandeIntervention::class);

        $request->session()->put('espace-client-demandes-interventions-qs', $request->query());

        $listing = app(DemandesInterventionsListing::class, ['client' => $client]);

        return view('espace-client.demandes-interventions.list', $listing->viewData('demandes', [
            'client' => $client,
            'etats' => EtatTache::options(),
        ]));
    }

    public function create(): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('create', DemandeIntervention::class);

        return view('espace-client.demandes-interventions.create', array_merge(
            $this->donneesFormulaire($client),
            ['demande' => new DemandeIntervention],
        ));
    }

    public function store(DemandeInterventionRequest $request): RedirectResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('create', DemandeIntervention::class);

        $donnees = $request->donneesValidees();

        // Numérotation incrémentale par client, partagée avec le back-office
        // (legacy : MAX+1 sur les demandes du client).
        $donnees['numero_ticket_client'] = DemandeIntervention::prochainNumeroPour($client);

        $donnees['validee_par_administrateur'] = $this->validationInitiale($client, $request);

        $demande = $client->demandesInterventions()->create($donnees);

        notify()->success('Votre demande d’intervention a été enregistrée.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    public function edit(DemandeIntervention $demande): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $demande);

        return view('espace-client.demandes-interventions.edit', array_merge(
            $this->donneesFormulaire($client, $demande),
            [
                'demande' => $demande,
                'interventions' => $demande->interventions()
                    ->with('intervenants')
                    ->orderBy('numero_sequence')
                    ->get(),
                'fichiers' => $demande->fichiersJoints(),
                'peutValider' => $this->peutValider($client, $demande),
            ],
        ));
    }

    public function update(DemandeIntervention $demande, DemandeInterventionRequest $request): RedirectResponse
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('update', $demande);

        $demande->update($request->donneesValidees());

        notify()->success('Votre demande d’intervention a été modifiée.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Validation d'une demande par l'administrateur client
     * (legacy `validation_adm_client` = 1).
     */
    public function valider(DemandeIntervention $demande): RedirectResponse
    {
        $client = $this->clientConnecte();

        abort_unless($this->peutValider($client, $demande), 403);

        $demande->update(['validee_par_administrateur' => true]);

        notify()->success('La demande a été validée.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Refus d'une demande par l'administrateur client
     * (legacy `validation_adm_client` = 2).
     *
     * Le refus passe aussi l'état à « Annulé interne », seulement si AXN n'a pas encore posé d'état (jamais écrasé).
     */
    public function refuser(DemandeIntervention $demande): RedirectResponse
    {
        $client = $this->clientConnecte();

        abort_unless($this->peutValider($client, $demande), 403);

        $donnees = ['validee_par_administrateur' => false];

        if ($demande->etat_id === null) {
            $etatRefus = $this->etatAnnuleInterne();

            if ($etatRefus !== null) {
                $donnees['etat_id'] = $etatRefus;
            }
        }

        $demande->update($donnees);

        notify()->success('La demande a été refusée.');

        return to_route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Valeur initiale de la validation à la création (legacy `clt_tache.php`) : client simple = validée d'office ; client complexe = `NULL`, sauf si l'auteur est l'administrateur client et a coché la validation immédiate.
     * Cette case est lue ici, pas dans le FormRequest, qui n'accepte jamais `validee_par_administrateur`.
     */
    private function validationInitiale(Client $client, Request $request): ?bool
    {
        if (! $client->est_complexe) {
            return true;
        }

        if ($this->estAdministrateurClient() && $request->boolean('valider')) {
            return true;
        }

        return null;
    }

    /**
     * Droit de valider ou de refuser : administrateur client d'un client
     * complexe, sur une demande de sa propre entreprise.
     */
    private function peutValider(Client $client, DemandeIntervention $demande): bool
    {
        return $this->estAdministrateurClient()
            && $client->est_complexe === true
            && $demande->client_id === $client->id;
    }

    /**
     * Identifiant de l'état « Annulé interne » (table `etats_taches`).
     * Résolu par libellé (le référentiel legacy n'a pas de code technique et reste modifiable). S'il est renommé, le refus se limite à `validee_par_administrateur = false`.
     */
    private function etatAnnuleInterne(): ?int
    {
        $etat = EtatTache::query()
            ->where('libelle', 'Annulé interne')
            ->first();

        return $etat?->id;
    }

    /**
     * Listes de saisie communes à la création et à la modification, filtrées sur le client connecté (revérifié par DemandeInterventionRequest).
     * Pas de liste des états : le portail ne les affiche qu'en lecture.
     *
     * @return array<string, mixed>
     */
    private function donneesFormulaire(Client $client, ?DemandeIntervention $demande = null): array
    {
        // Élément déjà enregistré : toujours proposé dans sa liste même archivé depuis (RT-4d),
        // sinon rouvrir une demande ancienne effacerait le matériel concerné.
        $courant = fn (string $type): ?int => $demande?->elementable_type === $type
            ? $demande->elementable_id
            : null;

        return [
            'client' => $client,
            'services' => $client->services()->actifs()->orderBy('nom')->pluck('nom', 'id')->all(),
            'niveauxProbleme' => DemandeInterventionRequest::NIVEAUX_PROBLEME,
            // Les quatre familles d'éléments d'une demande, sous leur nom de classe attendu par
            // `elementable_type` (pas de morphMap).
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
                        ->orderBy('libelle')
                        ->pluck('libelle', 'id')
                        ->all(),
                ],
            ],
        ];
    }
}
