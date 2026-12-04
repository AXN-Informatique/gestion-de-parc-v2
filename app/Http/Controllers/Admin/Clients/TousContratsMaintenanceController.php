<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Admin\ContratsMaintenanceTransversalListing;
use App\Models\Client;
use App\Models\ContratMaintenance;
use App\Models\EtatContratMaintenance;
use App\Models\TypeContratMaintenance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Module « Contrats de maintenance », tous clients confondus (entrée de menu).
 *
 * Même base que ContratsMaintenanceController, sans scope client, avec la colonne et
 * le filtre « client ». Ajout (modale) et édition réutilisent les routes imbriquées.
 */
class TousContratsMaintenanceController
{
    public function list(Request $request): View
    {
        Gate::authorize('viewAny', ContratMaintenance::class);

        $listing = app(ContratsMaintenanceTransversalListing::class);

        return view('admin.clients.tous-contrats-maintenance.list', $listing->viewData('contratsMaintenance', [
            'etats' => EtatContratMaintenance::options(),
            'types' => TypeContratMaintenance::options(),
            'clientFiltre' => $this->clientFiltre($request),
        ]));
    }

    /**
     * Client imposé par `s[client_id]` (lien « Voir tous les contrats » de la fiche
     * client), affiché en pastille au-dessus de la liste.
     */
    private function clientFiltre(Request $request): ?Client
    {
        $recherche = $request->query('s');
        $id = \is_array($recherche) ? (int) ($recherche['client_id'] ?? 0) : 0;

        return $id > 0 ? Client::withTrashed()->find($id) : null;
    }
}
