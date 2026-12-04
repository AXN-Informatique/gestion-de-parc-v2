<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Http\Listings\Admin\DemandesInterventionsTransversalArchivesListing;
use App\Http\Listings\Admin\DemandesInterventionsTransversalListing;
use App\Models\Client;
use App\Models\DemandeIntervention;
use App\Models\EtatTache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Module « Demandes d'intervention », tous clients confondus.
 *
 * Même base que DemandesInterventionsController, sans scope client, avec la colonne et
 * le filtre « client ». Création, édition, archivage et restauration réutilisent les
 * routes imbriquées sous le client (numérotation par client).
 */
class ToutesDemandesInterventionsController
{
    public function list(Request $request): View
    {
        Gate::authorize('viewAny', DemandeIntervention::class);

        $request->session()->put('toutes-demandes-interventions-qs', $request->query());

        $listing = app(DemandesInterventionsTransversalListing::class);

        return view('admin.clients.toutes-demandes-interventions.list', $listing->viewData('demandes', [
            'etats' => EtatTache::options(),
            'clientFiltre' => $this->clientFiltre($request),
            'demandesArchivees' => DemandeIntervention::onlyTrashed()->count(),
        ]));
    }

    public function archives(): View
    {
        Gate::authorize('viewAny', DemandeIntervention::class);

        $listing = app(DemandesInterventionsTransversalArchivesListing::class);

        return view('admin.clients.toutes-demandes-interventions.archives', $listing->viewData('demandes', [
            'etats' => EtatTache::options(),
        ]));
    }

    /**
     * Client imposé par `s[client_id]` (lien « Voir la liste complète » de la fiche
     * client), affiché en pastille au-dessus de la liste.
     */
    private function clientFiltre(Request $request): ?Client
    {
        $recherche = $request->query('s');
        $id = \is_array($recherche) ? (int) ($recherche['client_id'] ?? 0) : 0;

        return $id > 0 ? Client::withTrashed()->find($id) : null;
    }
}
