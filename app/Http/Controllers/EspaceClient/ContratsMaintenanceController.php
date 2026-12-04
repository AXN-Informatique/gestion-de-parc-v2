<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\EspaceClient\Concerns\PortailClient;
use App\Http\Listings\EspaceClient\ContratsMaintenanceListing;
use App\Models\ContratMaintenance;
use App\Models\Intervention;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Suivi mensuel du contrat de maintenance du client connecté (legacy `tache_lst.php` côté client).
 * **Lecture seule stricte**, administrateur-client compris : le legacy verrouille tous les champs d'excédent pour un compte client hors profil AXN. ContratMaintenancePolicy répond `false` à `create`/`update` pour tout `Client`.
 * **Pas de « Recalculer »** (geste AXN) : l'affichage lit `historiques_solde_contrat_maintenance` sans rien écrire, contrairement au legacy.
 * **Réservés à AXN, non transmis aux vues** : « Plafonné à » (`est_plafonne` / `plafond_minutes`), « Solde Actuel », « Plaf. ».
 * Pas de `{client}` dans les URL (garde) ; `Gate::forUser()` partout (cf. App\Http\Controllers\EspaceClient\Concerns\PortailClient).
 */
class ContratsMaintenanceController
{
    use PortailClient;

    /**
     * Liste des contrats du client connecté.
     *
     * **Écart assumé** : cet écran n'existe pas dans le legacy (`tache_lst.php` reçoit un `id_cm` connu). Il rend la fiche atteignable depuis le portail, comme les autres lots (liste + fiche).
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
     * Fiche d'un contrat : résumé + synthèse mensuelle ; avec `?mois=AAAA-MM`, détail des interventions de ce mois.
     * Le legacy chargeait ce détail en AJAX ; le portail n'a pas de JS applicatif, d'où un lien classique. Un `mois` absent ou mal formé n'affiche pas le détail.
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
     * Mois demandé pour le détail, au format `AAAA-MM`.
     * Absent ou non conforme = pas de détail (il ne filtre qu'un bloc d'affichage, un 404 serait disproportionné).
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
     * Consommation (minutes) par mois, indexée `AAAA-MM`.
     * Recalculée à l'affichage (le legacy ne la stockait pas), comme CalculSyntheseContratMaintenance : somme des durées des interventions du contrat dont `date_realisation` tombe dans le mois, et non `solde_debut - a_reporter` (faux si excédent validé ou mois plafonné). Aucune écriture.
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
     * Interventions du contrat pour le mois demandé (requête du legacy : `date_realisation` dans le mois).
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
}
