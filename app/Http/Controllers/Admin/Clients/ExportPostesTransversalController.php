<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\PostesTransversalExport;
use App\Models\Poste;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export tableur de l'intégralité des postes, tous clients confondus (legacy
 * `export_postes_csv.php`).
 *
 * Contrôleur invocable, même patron que ExportTempsInterventionsController et
 * ExportSituationContratsMaintenanceController : l'export n'a aucun critère, il
 * n'y a donc ni écran de paramétrage ni seconde action — le bouton de la liste
 * des clients suffit.
 *
 * Écran transverse : il ne dépend d'aucun client, d'où une route hors du préfixe
 * `{client}`, contrairement à l'export des postes d'un client.
 *
 * Permission : `manage clients`, portée par le groupe de routes et revérifiée
 * par la policy des postes. Le legacy court-circuitait son propre routeur (le
 * fichier n'incluait que `inc/config.php`) et ne se protégeait que par un test
 * de profil écrit à la main (`$LogProfil == "ADM"`), c'est-à-dire l'ensemble des
 * intervenants AXN sans distinction : il n'existe ni côté legacy ni dans ce
 * projet de niveau intermédiaire entre « intervenant » et « super-administrateur »
 * sur lequel s'appuyer. Restreindre davantage serait un durcissement inventé.
 */
class ExportPostesTransversalController
{
    public function __invoke(): BinaryFileResponse
    {
        // PhpSpreadsheet garde toutes les cellules en mémoire : sur tout le parc de postes,
        // les 128 Mo / 30 s par défaut de PHP-FPM font échouer l'export en
        // erreur 500. Le relèvement est limité à cette requête.
        ini_set('memory_limit', '512M');
        set_time_limit(0);

        Gate::authorize('viewAny', Poste::class);

        return Excel::download(
            new PostesTransversalExport,
            'postes-tous-clients.xlsx',
        );
    }
}
