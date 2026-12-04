<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\TempsInterventionsExport;
use App\Models\Intervention;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export tableur des temps d'intervention, tous clients confondus (legacy
 * `export_temps_csv.php`).
 *
 * Contrôleur invocable sans critère, transverse (route hors du préfixe `{client}`).
 * Permission `manage clients`. Le legacy réservait la page au profil « ADM » (tous les
 * intervenants AXN) : aucun niveau intermédiaire n'existe, restreindre davantage
 * serait inventé.
 */
class ExportTempsInterventionsController
{
    public function __invoke(): BinaryFileResponse
    {
        // PhpSpreadsheet garde toutes les cellules en mémoire : sur près de 60 000 lignes,
        // les 128 Mo / 30 s par défaut de PHP-FPM font échouer l'export en
        // erreur 500. Le relèvement est limité à cette requête.
        ini_set('memory_limit', '1G');
        set_time_limit(0);

        Gate::authorize('viewAny', Intervention::class);

        return Excel::download(
            new TempsInterventionsExport,
            'temps-interventions.xlsx',
        );
    }
}
