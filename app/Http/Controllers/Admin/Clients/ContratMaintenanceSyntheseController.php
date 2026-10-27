<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Suivi mensuel du solde d'un contrat de maintenance (legacy
 * `contrat_maintenance_pdf.php` et `suivi_cm_csv.php`, pour leur partie
 * consultation).
 *
 * L'affichage lit les lignes déjà persistées dans
 * `historiques_solde_contrat_maintenance` sans jamais recalculer automatiquement
 * — c'est précisément l'effet de bord du legacy qui n'est pas reproduit, où la
 * simple consultation d'un PDF de suivi réécrivait en base l'historique complet
 * du contrat, sur toute sa durée. Le recalcul est un geste explicite
 * (`recalculer()`), déclenché par un bouton dédié.
 *
 * Le calcul lui-même appartient au seul service
 * App\Services\ContratsMaintenance\CalculSyntheseContratMaintenance (port du
 * moteur legacy `inc/fonctions_calcul_synthese.php`), là où le legacy en avait
 * deux, divergents.
 */
class ContratMaintenanceSyntheseController
{
    public function __construct(
        private readonly CalculSyntheseContratMaintenance $calcul,
    ) {}

    public function show(Client $client, ContratMaintenance $contrat): View
    {
        // Le paramètre doit s'appeler `$contrat`, pas `$contratMaintenance` : le
        // slug de route est `{contrat}` (routes/web/admin/clients.php), et la
        // résolution implicite de Laravel par correspondance de nom échoue
        // silencieusement sur un nom différent (modèle vide, id null) plutôt que
        // de retomber sur une correspondance par type — vérifié empiriquement.
        $contratMaintenance = $contrat;

        Gate::authorize('view', $contratMaintenance);

        $contratMaintenance->load(['type', 'etat', 'periodicite', 'paiement']);

        return view('admin.clients.contrats-maintenance.synthese', [
            'client' => $client,
            'contratMaintenance' => $contratMaintenance,
            'historiquesSolde' => $contratMaintenance->historiquesSolde()
                ->orderByDesc('mois')
                ->get(),
        ]);
    }

    /**
     * Recalcule et persiste le solde du contrat sur toute sa durée. Les mois
     * déjà enregistrés conservent leurs champs saisis manuellement (excédent
     * facturé, validation, commentaire, plafonnement) — seuls solde,
     * consommation et report sont recalculés à partir des données actuelles.
     */
    public function recalculer(Client $client, ContratMaintenance $contrat): RedirectResponse
    {
        // Cf. commentaire de show() : le paramètre doit s'appeler `$contrat`.
        $contratMaintenance = $contrat;

        Gate::authorize('update', $contratMaintenance);

        $this->calcul->calculer($contratMaintenance);

        notify()->success('Le solde du contrat a été recalculé.');

        return redirect()->route('admin.clients.contrats-maintenance.synthese', [$client, $contratMaintenance]);
    }
}
