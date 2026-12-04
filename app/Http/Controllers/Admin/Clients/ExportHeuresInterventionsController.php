<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\HeuresInterventionsExport;
use App\Http\Requests\Admin\Clients\ExportHeuresInterventionsRequest;
use App\Models\Client;
use App\Models\Intervention;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export des heures d'intervention d'un client (legacy `export_heures_client.php`
 * pour les critères, `export_heures_client.xls.php` pour la génération).
 *
 * Document transverse traité dans son propre contrôleur. Il porte sur tous les
 * contrats du client, d'où une route hors du préfixe `{contrat}`.
 * Le legacy contournait son routeur (test de profil manuel) : ici middleware
 * `can:manage clients` et policy des comptes-rendus, qui sont les données exportées.
 */
class ExportHeuresInterventionsController
{
    public function export(Client $client, ExportHeuresInterventionsRequest $request): BinaryFileResponse
    {
        // PhpSpreadsheet garde toutes les cellules en mémoire : le plus gros client (≈ 3 600 comptes-rendus) demande
        // ≈ 135 Mo, au-delà des 128 Mo de PHP-FPM. Le relèvement est limité à cette requête.
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        Gate::authorize('viewAny', Intervention::class);

        return Excel::download(
            new HeuresInterventionsExport($client, $request->validated()),
            'heures-interventions-'.Str::slug($client->raison_sociale).'.xlsx',
        );
    }
}
