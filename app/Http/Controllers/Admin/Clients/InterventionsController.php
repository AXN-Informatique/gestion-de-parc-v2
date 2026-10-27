<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Clients\InterventionsListing;
use App\Http\Requests\Admin\Clients\InterventionRequest;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Comptes-rendus d'intervention d'une demande (legacy `clt_tache.php`, bloc
 * « compte-rendu » du formulaire).
 *
 * Ressource imbriquée à deux niveaux (client → demande → intervention), même
 * patron que les configurations réseau d'un poste en Phase 3 : la demande est
 * résolue à travers le client et l'intervention à travers la demande
 * (scopeBindings), un id étranger donne donc un 404 et non la fiche d'un autre
 * client.
 *
 * Pas de `destroy` ni de `enable`/`disable` : le legacy ne supprime jamais un
 * compte-rendu et n'a pas de notion d'actif sur cette entité.
 *
 * **Écarts assumés, documentés :**
 * - Le contrôle `verif_date_cm()` (alerte si la date de réalisation sort de la
 *   période du contrat) et le recalcul de synthèse `calcul_synthese_contrat`
 *   relèvent de la Phase 8 : la table `contrats_maintenance` n'existe pas encore.
 * - L'envoi de la fiche par e-mail (`clt_tache_mail.php`) et les sorties
 *   PDF/impression relèvent de la Phase 10. C'est cet envoi, et lui seul, qui
 *   renseigne `date_envoi_mail`/`destinataires_mail` : ces colonnes ne sont donc
 *   pas éditables ici, seulement affichées.
 */
class InterventionsController
{
    public function list(Client $client, DemandeIntervention $demande, Request $request): View
    {
        Gate::authorize('viewAny', Intervention::class);

        $request->session()->put('interventions-qs', $request->query());

        $listing = app(InterventionsListing::class, ['demande' => $demande]);

        return view('admin.clients.demandes-interventions.interventions.list', $listing->viewData('interventions', [
            'client' => $client,
            'demande' => $demande,
        ]));
    }

    public function create(Client $client, DemandeIntervention $demande): View
    {
        Gate::authorize('create', Intervention::class);

        return view('admin.clients.demandes-interventions.interventions.create', array_merge(
            $this->donneesFormulaire($client, $demande, new Intervention),
            ['intervention' => new Intervention],
        ));
    }

    public function store(
        Client $client,
        DemandeIntervention $demande,
        InterventionRequest $request,
    ): RedirectResponse {
        Gate::authorize('create', Intervention::class);

        $donnees = $request->validated();

        // Numérotation incrémentale par demande (legacy : MAX+1 sur les
        // interventions de la demande, ou 1 si aucune).
        $donnees['numero_sequence'] = (int) $demande->interventions()->max('numero_sequence') + 1;

        $intervention = $demande->interventions()->create($donnees);

        // Le total de la demande est un agrégat stocké : il est refait à chaque
        // écriture sur une intervention, en un point unique (cf. le docblock de
        // DemandeIntervention::rafraichirDureeTotale()).
        $demande->rafraichirDureeTotale();

        notify()->success('Le compte-rendu d’intervention a été créé.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    public function edit(Client $client, DemandeIntervention $demande, Intervention $intervention): View
    {
        Gate::authorize('update', $intervention);

        return view('admin.clients.demandes-interventions.interventions.edit', array_merge(
            $this->donneesFormulaire($client, $demande, $intervention),
            [
                'intervention' => $intervention,
                'intervenants' => $intervention->intervenants()->with('intervenant')->get(),
                'techniciens' => User::query()
                    ->orderBy('lastname')
                    ->orderBy('firstname')
                    ->get()
                    ->pluck('name', 'id')
                    ->all(),
                'fichiers' => $intervention->fichiersJoints(),
            ],
        ));
    }

    public function update(
        Client $client,
        DemandeIntervention $demande,
        Intervention $intervention,
        InterventionRequest $request,
    ): RedirectResponse {
        Gate::authorize('update', $intervention);

        $intervention->update($request->validated());

        $demande->rafraichirDureeTotale();

        notify()->success('Le compte-rendu d’intervention a été modifié.');

        return redirect()->route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]);
    }

    /**
     * Listes de saisie communes à la création et à la modification, toutes
     * filtrées sur le client de la route (isolation multi-client du legacy,
     * revérifiée par InterventionRequest).
     *
     * `$intervention` porte les valeurs actuellement sélectionnées (vide à la
     * création) : un objet de compte-rendu ou une licence archivés depuis restent
     * proposés tant qu'ils sont la valeur courante du compte-rendu (RT-4d).
     *
     * @return array<string, mixed>
     */
    private function donneesFormulaire(Client $client, DemandeIntervention $demande, Intervention $intervention): array
    {
        return [
            'client' => $client,
            'demande' => $demande,
            // Un site archivé depuis reste proposé tant qu'il est la valeur
            // courante du compte-rendu (RT-4d), faute de quoi rouvrir une
            // intervention ancienne effacerait silencieusement son site.
            'sites' => $client->sites()->actifsOuCourant($intervention->site_id)->orderBy('nom')->pluck('nom', 'id')->all(),
            // Le legacy filtre cette liste sur `t19_actif = 1` et le client courant.
            'objetsCompteRendu' => $client->objetsCompteRendu()
                ->actifsOuCourant($intervention->objet_compte_rendu_id)
                ->orderBy('libelle')
                ->pluck('libelle', 'id')
                ->all(),
            'logiciels' => $client->logiciels()
                ->actifsOuCourant($intervention->client_logiciel_id)
                ->with('logiciel')
                ->get()
                ->pluck('logiciel.nom', 'id')
                ->filter()
                ->all(),
            // Vocabulaire fermé proposé par le legacy pour le sujet principal.
            'sujets' => ['Matériel', 'Réseau', 'Logiciel', 'Utilisateur'],
        ];
    }
}
