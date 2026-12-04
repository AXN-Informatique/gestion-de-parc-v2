<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\Intervention;
use App\Services\Exports\CatalogueExports;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Écran unique des exports Excel (remplace les liens du menu « Gestion » de la v1 : export liste CM, export des heures,
 * export heures client, export des postes, suivi clients).
 *
 * L'écran ne génère rien lui-même : il décrit chaque export, recueille ses critères et appelle la route de téléchargement
 * existante. Permission `manage clients` (middleware de groupe) ; le choix du client du panneau « Heures d'un client »
 * se limite aux clients actifs, comme la liste des clients.
 */
class ExportsController
{
    public function index(Request $request, CatalogueExports $catalogue): View
    {
        Gate::authorize('viewAny', Intervention::class);

        $clientId = $request->integer('client') ?: null;

        return view('admin.exports.index', [
            'entrees' => $catalogue->entrees(),
            'clients' => Client::query()->orderBy('raison_sociale')->get(['id', 'raison_sociale']),
            'clientPreselectionneId' => $clientId,
            'urlHeuresClient' => route('admin.clients.contrats-maintenance.export-heures.export', ['client' => '__CLIENT__']),
            'urlContratsClient' => route('admin.exports.contrats-client', ['client' => '__CLIENT__']),
        ]);
    }

    /**
     * Contrats d'un client, du plus récent au plus ancien, pour le sélecteur de contrat du panneau.
     */
    public function contratsClient(Client $client): JsonResponse
    {
        Gate::authorize('viewAny', ContratMaintenance::class);

        return response()->json(
            $client->contratsMaintenance()
                ->orderByDesc('date_debut')
                ->get(['id', 'numero_contrat', 'intitule', 'date_fin'])
                ->map(static fn (ContratMaintenance $contrat): array => [
                    'id' => $contrat->id,
                    'libelle' => trim($contrat->numero_contrat.' — '.($contrat->intitule ?? '')),
                    'termine' => $contrat->date_fin->isPast(),
                ])
                ->all(),
        );
    }
}
