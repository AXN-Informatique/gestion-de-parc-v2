<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\HeuresInterventionsExport;
use App\Http\Requests\Admin\Clients\ExportHeuresInterventionsRequest;
use App\Models\Client;
use App\Models\Intervention;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Export des heures d'intervention d'un client (legacy `export_heures_client.php`
 * pour l'écran de critères, `export_heures_client.xls.php` pour la génération).
 *
 * Même parti pris que ContratMaintenanceSyntheseController (Phase 8) : un
 * document transverse au domaine se traite dans son propre contrôleur, pas dans
 * celui de la ressource « contrat de maintenance ».
 *
 * L'écran est rattaché aux contrats de maintenance parce que le contrat est le
 * critère principal de l'export — mais il porte sur tous les contrats du client
 * à la fois, d'où une route hors du préfixe `{contrat}`.
 *
 * Le legacy court-circuitait son propre routeur (`export_heures_client.xls.php`
 * n'incluait que `inc/config.php`, jamais `inc/haut.php`) : la page n'était
 * protégée que par un test de profil écrit à la main. Ici les deux routes
 * passent par le middleware `can:manage clients` du groupe et par la policy des
 * comptes-rendus d'intervention — ce sont eux qui sont exportés, le contrat de
 * maintenance n'étant qu'un critère de filtre.
 */
class ExportHeuresInterventionsController
{
    public function form(Client $client): View
    {
        Gate::authorize('viewAny', Intervention::class);

        return view('admin.clients.contrats-maintenance.export-heures', [
            'client' => $client,
            'contratsMaintenance' => $client->contratsMaintenance()
                ->orderByDesc('date_debut')
                ->get(),
        ]);
    }

    public function export(Client $client, ExportHeuresInterventionsRequest $request): BinaryFileResponse
    {
        Gate::authorize('viewAny', Intervention::class);

        return Excel::download(
            new HeuresInterventionsExport($client, $request->validated()),
            'heures-interventions-'.Str::slug($client->raison_sociale).'.xlsx',
        );
    }
}
