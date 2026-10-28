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
 * Contrôleur invocable : l'export n'a aucun critère, il n'y a donc ni écran de
 * paramétrage ni seconde action — le bouton de la liste des clients suffit.
 *
 * Écran transverse : il ne dépend d'aucun client, d'où une route hors du préfixe
 * `{client}`, contrairement à l'export des heures d'un client.
 *
 * Permission : `manage clients`, portée par le groupe de routes. Le legacy
 * réservait cette page au profil « ADM », c'est-à-dire à l'ensemble des
 * intervenants AXN sans distinction — il n'existe pas dans le legacy de niveau
 * intermédiaire entre « intervenant » et « super-administrateur » sur lequel
 * s'appuyer, et le projet Laravel ne définit rien de tel non plus (seul
 * `is_super_admin()` existe, réservé aux outils techniques). Restreindre
 * davantage serait un durcissement inventé, pas une reprise.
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
