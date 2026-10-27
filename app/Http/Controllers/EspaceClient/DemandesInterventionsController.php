<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Enums\FamilleListe;
use App\Http\Listings\EspaceClient\DemandesInterventionsListing;
use App\Http\Requests\EspaceClient\DemandeInterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\ElementReseau;
use App\Models\ElementTelecom;
use App\Models\Imprimante;
use App\Models\Liste;
use App\Models\Poste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Demandes d'intervention du client connecté — portail self-service
 * (legacy `clt_tache.php` vu depuis un compte client, niveau 4
 * « Utilisateur-Client » du legacy).
 *
 * Pendant client de Admin\Clients\DemandesInterventionsController, dont il
 * reprend le patron. Deux différences structurantes :
 *
 *  1. **Pas de `{client}` dans les URL.** Le client est celui du garde `client`,
 *     jamais un paramètre : il n'y a aucune façon d'exprimer une demande portant
 *     sur un autre client, et la ressource n'est plus imbriquée. Les demandes
 *     restent résolues par binding implicite, l'appartenance étant vérifiée par
 *     la policy — d'où l'usage systématique de `Gate::forUser()` ci-dessous :
 *     `Gate::authorize()` résoudrait l'utilisateur du garde par défaut (`web`),
 *     qui est vide sur le portail.
 *
 *  2. **Jeu de champs réduit.** Le formulaire client ne porte ni l'état, ni le
 *     demandeur AXN, ni la validation (cf. DemandeInterventionRequest) : ces
 *     champs ne sont pas seulement masqués, ils sont absents du FormRequest et
 *     donc ignorés même sur un POST forgé — là où le legacy se contentait de
 *     rendre les listes déroulantes `disabled`.
 *
 * **Workflow de validation à trois états** (legacy `validation_adm_client`,
 * 0/1/2), rétabli par ce portail :
 *  - `NULL` = demande non lue par l'administrateur client ;
 *  - `true` = validée ;
 *  - `false` = refusée, doublée par l'état « Annulé interne » quand la demande
 *    n'a pas encore d'état posé par AXN.
 *
 * Il n'a de sens que chez un client « complexe » (`clients.est_complexe`, seul
 * cas où le second compte — administrateur client — existe). Chez un client
 * simple, toute demande est validée d'office à la création, comme le legacy.
 *
 * **Écarts assumés, documentés plutôt qu'improvisés :**
 * - Le legacy remettait la validation à « non lue » dès qu'un simple utilisateur
 *   modifiait une demande déjà validée. Ce n'est pas reproduit : la validation
 *   n'évolue ici que par les deux actions dédiées, conformément au parti pris
 *   « `validee_par_administrateur` n'est jamais une entrée du formulaire ».
 * - Le mail de notification à la création (`SendMailTache2`) relève du chantier
 *   notifications, hors périmètre ici.
 * - `created_by`/`updated_by` restent NULL sur les écritures du portail :
 *   axn/laravel-eloquent-authorable lit le garde configuré globalement (`web`),
 *   pas le garde courant. Les deux colonnes sont nullable, et un client n'est de
 *   toute façon pas un `users.id` — c'est le comportement voulu.
 */
class DemandesInterventionsController
{
    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', DemandeIntervention::class);

        $request->session()->put('espace-client-demandes-interventions-qs', $request->query());

        $listing = app(DemandesInterventionsListing::class, ['client' => $client]);

        return view('espace-client.demandes-interventions.list', $listing->viewData('demandes', [
            'client' => $client,
            'etats' => Liste::optionsPour(FamilleListe::EtatTache),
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

        return redirect()->route('espace-client.demandes-interventions.edit', $demande);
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

        return redirect()->route('espace-client.demandes-interventions.edit', $demande);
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

        return redirect()->route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Refus d'une demande par l'administrateur client
     * (legacy `validation_adm_client` = 2).
     *
     * Le legacy double le refus d'un basculement de l'état vers « Annulé
     * interne », mais seulement quand la demande n'a pas encore d'état : un état
     * déjà posé par AXN (en cours, terminé…) n'est jamais écrasé.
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

        return redirect()->route('espace-client.demandes-interventions.edit', $demande);
    }

    /**
     * Client authentifié sur le garde `client`.
     *
     * Le groupe de middlewares `axn-auth-client` garantit sa présence ; le
     * `abort_unless` n'est qu'un garde-fou de typage, pour ne jamais manipuler un
     * `null` silencieux dans les requêtes scopées.
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }

    /**
     * Valeur initiale de la validation à la création (legacy `clt_tache.php`).
     *
     * - Client simple (`est_complexe` à false) : il n'y a pas d'administrateur
     *   client, la demande est validée d'office.
     * - Client complexe : la demande part « non lue » (`NULL`), sauf si son
     *   auteur est justement l'administrateur client et qu'il a coché la
     *   validation immédiate.
     *
     * Cette case n'est volontairement pas un champ du FormRequest : celui-ci
     * n'accepte jamais `validee_par_administrateur`, quelle que soit l'origine du
     * POST. Elle est lue ici, explicitement, et seulement dans le cas où elle a
     * un sens — un utilisateur simple qui la posterait n'obtiendrait rien.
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
     * Profil du compte connecté : le garde `client` porte l'entreprise, la
     * session porte lequel de ses deux comptes a servi (cf.
     * App\Http\Requests\EspaceClient\LoginRequest).
     */
    private function estAdministrateurClient(): bool
    {
        return session('espace_client.est_administrateur') === true;
    }

    /**
     * Identifiant de l'état « Annulé interne » de la famille `etat_tache`.
     *
     * Résolu par libellé, faute de mieux : la colonne `code` de `listes` est
     * vide sur toute la famille (référentiel repris tel quel du legacy), et cet
     * état reste librement modifiable depuis l'écran Paramètres. Un référentiel
     * renommé fait donc simplement retomber le refus sur le seul
     * `validee_par_administrateur = false`, sans erreur ni état arbitraire — le
     * refus n'est pas perdu pour autant.
     */
    private function etatAnnuleInterne(): ?int
    {
        $etat = Liste::query()
            ->pourFamille(FamilleListe::EtatTache)
            ->where('libelle', 'Annulé interne')
            ->first();

        return $etat?->id;
    }

    /**
     * Listes de saisie communes à la création et à la modification, toutes
     * filtrées sur le client connecté (isolation multi-client du legacy,
     * revérifiée côté validation par DemandeInterventionRequest).
     *
     * Pas de liste des états : le portail client n'affiche l'état qu'en lecture.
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
            'services' => $client->services()->actifs()->orderBy('nom')->pluck('nom', 'id')->all(),
            'niveauxProbleme' => DemandeInterventionRequest::NIVEAUX_PROBLEME,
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
