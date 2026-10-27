<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Listings\EspaceClient\ContratsMaintenanceListing;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Intervention;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Suivi mensuel du contrat de maintenance du client connecté — portail
 * self-service (legacy `tache_lst.php` vu depuis un compte client).
 *
 * **Lecture seule stricte, administrateur-client compris.** `www/tache_lst.php`
 * pose `$disabled = 'disabled'` dès que le compte connecté est un compte client
 * hors profil AXN (`$Log_id_client` non vide ET `$LogProfil != "ADM"`), sans
 * exception de profil : champs d'excédent facturé (heures/minutes), case
 * « excédent validé » (`valide_excedent`) et commentaire d'excédent sont tous
 * verrouillés, et les `<input>` correspondants sont même enveloppés dans un
 * `<div style="display:'none';">` pour un profil non-ADM. Le bouton
 * d'enregistrement n'est rendu que `if ($LogProfil == "ADM")`. Aucune route
 * d'écriture n'existe donc ici, et ContratMaintenancePolicy répond `false` à
 * `create`/`update` pour tout `Client`.
 *
 * **Pas de bouton « Recalculer »** non plus : le recalcul du solde est un geste
 * AXN (Admin\Clients\ContratMaintenanceSyntheseController::recalculer(), gardé
 * par `update`). Comme côté Admin, l'affichage lit l'historique déjà persisté
 * dans `historiques_solde_contrat_maintenance` et ne déclenche **aucun** calcul —
 * c'est précisément l'effet de bord du legacy qui n'est pas reproduit, où une
 * simple consultation réécrivait en base tout l'historique du contrat.
 *
 * **Champs réservés à AXN, non transmis aux vues** (legacy : blocs
 * `if ($LogProfil == "ADM")`) : la colonne « Plafonné à » du résumé
 * (`est_plafonne` / `plafond_minutes`), la colonne « Solde Actuel » et la colonne
 * « Plaf. » de la synthèse mensuelle.
 *
 * Comme les autres contrôleurs du portail : pas de `{client}` dans les URL (il
 * vient du garde), et `Gate::forUser()` partout — `Gate::authorize()` résoudrait
 * l'utilisateur du garde par défaut (`web`), vide ici.
 */
class ContratsMaintenanceController
{
    /**
     * Liste des contrats du client connecté.
     *
     * **Écart assumé : cet écran n'existe pas dans le legacy.** `tache_lst.php`
     * est atteint avec un `id_cm` déjà connu, depuis un lien externe hors du
     * périmètre self-service. La liste est ajoutée pour rendre la fiche
     * atteignable depuis le portail et rester homogène avec les Lots 2 à 4
     * (toujours un couple liste+fiche).
     */
    public function list(Request $request): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('viewAny', ContratMaintenance::class);

        $request->session()->put('espace-client-contrats-maintenance-qs', $request->query());

        $listing = app(ContratsMaintenanceListing::class, ['client' => $client]);

        return view('espace-client.contrats-maintenance.list', $listing->viewData('contratsMaintenance', [
            'client' => $client,
        ]));
    }

    /**
     * Fiche d'un contrat : résumé + synthèse mensuelle, et, si le paramètre
     * `mois` est présent, le détail des interventions réalisées ce mois-là sur ce
     * contrat.
     *
     * Le legacy chargeait ce détail en AJAX au clic sur une ligne de la synthèse
     * (`affiche_detail()`), le portail n'ayant aucun JavaScript applicatif
     * (convention n°3 du plan de migration) : chaque ligne de la synthèse est ici
     * un lien classique vers cette même action avec `?mois=AAAA-MM`. Un `mois`
     * absent ou mal formé n'affiche simplement pas le bloc de détail.
     */
    public function show(Request $request, ContratMaintenance $contratMaintenance): View
    {
        $client = $this->clientConnecte();

        Gate::forUser($client)->authorize('view', $contratMaintenance);

        $contratMaintenance->load(['etat', 'periodicite', 'paiement']);

        $historiquesSolde = $contratMaintenance->historiquesSolde()
            ->orderByDesc('mois')
            ->get();

        $moisSelectionne = $this->moisDemande($request);

        return view('espace-client.contrats-maintenance.show', [
            'client' => $client,
            'contratMaintenance' => $contratMaintenance,
            'historiquesSolde' => $historiquesSolde,
            'consommations' => $this->consommationsParMois($contratMaintenance),
            'moisSelectionne' => $moisSelectionne,
            'interventionsDuMois' => $moisSelectionne instanceof CarbonImmutable
                ? $this->interventionsDuMois($contratMaintenance, $moisSelectionne)
                : null,
        ]);
    }

    /**
     * Mois demandé pour le détail des interventions, au format `AAAA-MM`.
     *
     * Une valeur absente ou non conforme vaut « pas de détail demandé » : ce
     * paramètre n'ouvre aucune ressource, il ne filtre qu'un bloc d'affichage
     * déjà restreint au contrat servi par la policy — un 404 serait disproportionné.
     */
    private function moisDemande(Request $request): ?CarbonImmutable
    {
        $mois = $request->query('mois');

        if (! \is_string($mois) || preg_match('/^\d{4}-\d{2}$/', $mois) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $mois.'-01');

        return $date !== false ? $date->startOfMonth() : null;
    }

    /**
     * Consommation (en minutes) mois par mois, indexée `AAAA-MM`.
     *
     * Le legacy affichait cette colonne « Conso » sans jamais la stocker (calcul
     * AJAX), et `historiques_solde_contrat_maintenance` ne la porte pas non plus :
     * elle est donc recalculée à l'affichage. La définition reprise est **celle
     * du service de calcul** (App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance)
     * — somme des durées totales des interventions rattachées au contrat dont la
     * `date_realisation` tombe dans le mois —, et non une soustraction
     * `solde_debut - a_reporter`, qui serait fausse dès qu'un excédent est validé
     * ou que le mois est plafonné.
     *
     * Aucune écriture : contrairement au legacy, afficher ce suivi ne persiste
     * rien.
     *
     * @return array<string, int>
     */
    private function consommationsParMois(ContratMaintenance $contratMaintenance): array
    {
        $consommations = [];

        $interventions = Intervention::query()
            ->where('contrat_maintenance_id', $contratMaintenance->id)
            ->whereNotNull('date_realisation')
            ->with('intervenants')
            ->get();

        foreach ($interventions as $intervention) {
            $mois = $intervention->date_realisation?->format('Y-m');

            if ($mois === null) {
                continue;
            }

            $consommations[$mois] = ($consommations[$mois] ?? 0) + $intervention->dureeTotaleMinutes();
        }

        return $consommations;
    }

    /**
     * Interventions réalisées sur ce contrat pendant le mois demandé.
     *
     * Reprise de la requête du legacy (`WHERE id_cm_fk = … AND date_realisation
     * >= début AND date_realisation < début du mois suivant`), avec les mêmes
     * colonnes affichées : n°, date, titre de la demande, site, durée.
     *
     * @return Collection<int, Intervention>
     */
    private function interventionsDuMois(ContratMaintenance $contratMaintenance, CarbonImmutable $mois): Collection
    {
        return Intervention::query()
            ->where('contrat_maintenance_id', $contratMaintenance->id)
            ->whereBetween('date_realisation', [
                $mois->startOfMonth()->toDateString(),
                $mois->endOfMonth()->toDateString(),
            ])
            ->with(['demandeIntervention', 'site', 'intervenants'])
            ->orderBy('date_realisation')
            ->orderBy('demande_intervention_id')
            ->orderBy('numero_sequence')
            ->get();
    }

    /**
     * Client authentifié sur le garde `client`.
     *
     * Le groupe de middlewares `axn-auth-client` garantit sa présence ; le
     * `abort_unless` n'est qu'un garde-fou de typage.
     */
    private function clientConnecte(): Client
    {
        $client = Auth::guard('client')->user();

        abort_unless($client instanceof Client, 403);

        return $client;
    }
}
