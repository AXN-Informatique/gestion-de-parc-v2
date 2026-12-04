<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\PostesTransversalExport;
use App\Models\Poste;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export tableur de tous les postes, tous clients confondus (legacy
 * `export_postes_csv.php`).
 *
 * Contrôleur invocable sans critère (bouton de la liste des clients). Transverse :
 * route hors du préfixe `{client}`. Permission `manage clients` (groupe de routes) et
 * policy des postes. Le legacy testait `$LogProfil == "ADM"` (tous les intervenants
 * AXN) : aucun niveau intermédiaire n'existe, restreindre davantage serait inventé.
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
