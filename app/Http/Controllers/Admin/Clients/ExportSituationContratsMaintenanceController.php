<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\SituationContratsMaintenanceExport;
use App\Models\ContratMaintenance;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export tableur de la situation de tous les contrats de maintenance à la date
 * du jour (legacy `suivi_cm_a_la_date_du_jour.php`).
 *
 * Contrôleur invocable sans critère, transverse (route hors du préfixe `{client}`).
 * Le legacy testait `$LogProfil == "ADM"` : ici `can:manage clients` et la policy des
 * contrats. **Aucune écriture** : l'historique de solde est lu, jamais recalculé.
 */
class ExportSituationContratsMaintenanceController
{
    public function __invoke(): BinaryFileResponse
    {
        Gate::authorize('viewAny', ContratMaintenance::class);

        return Excel::download(
            new SituationContratsMaintenanceExport,
            'situation-contrats-maintenance.xlsx',
        );
    }
}
