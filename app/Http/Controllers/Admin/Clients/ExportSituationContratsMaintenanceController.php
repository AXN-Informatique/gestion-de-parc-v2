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
 * Contrôleur invocable, même patron que ExportTempsInterventionsController :
 * l'export n'a aucun critère, il n'y a donc ni écran de paramétrage ni seconde
 * action — le bouton de la liste des clients suffit.
 *
 * Écran transverse : il ne dépend d'aucun client, d'où une route hors du préfixe
 * `{client}`.
 *
 * Le legacy court-circuitait son propre routeur (le fichier n'incluait que
 * `inc/config.php`, jamais `inc/haut.php`) : la page n'était protégée que par un
 * test de profil écrit à la main (`$LogProfil == "ADM"`). Ici la route passe par
 * le middleware `can:manage clients` du groupe et par la policy des contrats de
 * maintenance.
 *
 * **Aucune écriture** : l'export lit l'historique de solde déjà persisté, il ne
 * déclenche aucun recalcul — contrairement au legacy, dont la consultation
 * réécrivait des données.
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
