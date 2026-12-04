<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\MensuelContratsMaintenanceExport;
use App\Http\Requests\Admin\Clients\ExportMensuelContratsMaintenanceRequest;
use App\Models\ContratMaintenance;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export mensuel détaillé des contrats de maintenance (legacy `suivi_cm_csv.php`).
 *
 * Même patron que ExportHeuresInterventionsController (critères puis génération),
 * mais transverse à tous les clients. Le legacy contournait son routeur
 * (`$LogProfil == "ADM"`) : ici `can:manage clients` et la policy des contrats.
 * **Aucune écriture** : l'export lit l'historique persisté, sans recalcul
 * (le legacy le réécrivait pour tous les contrats listés).
 */
class ExportMensuelContratsMaintenanceController
{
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
