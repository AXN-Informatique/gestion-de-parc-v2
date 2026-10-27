<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\MensuelContratsMaintenanceExport;
use App\Http\Requests\Admin\Clients\ExportMensuelContratsMaintenanceRequest;
use App\Models\ContratMaintenance;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export mensuel détaillé des contrats de maintenance (legacy
 * `suivi_cm_csv.php`).
 *
 * Même patron que ExportHeuresInterventionsController — un écran de critères
 * puis la génération — mais sans client dans la route : l'export est transverse
 * à tous les clients, comme l'export de situation à la date du jour.
 *
 * Le legacy court-circuitait son propre routeur (le fichier n'incluait que
 * `inc/config.php`, jamais `inc/haut.php`) : la page n'était protégée que par un
 * test de profil écrit à la main (`$LogProfil == "ADM"`). Ici les deux routes
 * passent par le middleware `can:manage clients` du groupe et par la policy des
 * contrats de maintenance.
 *
 * **Aucune écriture** : l'export lit l'historique de solde déjà persisté, il ne
 * déclenche aucun recalcul — contrairement au legacy, dont la génération
 * réécrivait l'historique complet de tous les contrats listés.
 */
class ExportMensuelContratsMaintenanceController
{
    public function form(): View
    {
        Gate::authorize('viewAny', ContratMaintenance::class);

        return view('admin.clients.contrats-maintenance.export-mensuel');
    }

    public function export(ExportMensuelContratsMaintenanceRequest $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', ContratMaintenance::class);

        $mois = $request->mois();

        return Excel::download(
            new MensuelContratsMaintenanceExport($mois),
            'contrats-maintenance-'.$mois->format('Y-m').'.xlsx',
        );
    }
}
