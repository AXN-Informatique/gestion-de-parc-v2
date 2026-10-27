<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\JournalConnexionsExport;
use App\Http\Listings\Clients\JournalConnexionsListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Journal des connexions à l'extranet client (legacy `suivi_clients_csv.php`).
 *
 * Écran transverse : il porte sur tous les clients à la fois, il n'est donc pas
 * imbriqué sous `{client}` — mais il reste dans le domaine « clients » et sous
 * sa permission `manage clients`, portée par le groupe de routes.
 *
 * Le legacy n'offrait qu'un export brut, sans écran ni filtre, et le lisait sur
 * une table `logs` d'un schéma codé en dur (`parc_preprod`). Ici la source est
 * `authentication_logs`, alimentée par axn/laravel-authentication-logs pour les
 * deux guards de l'application : la consultation est un listing filtrable
 * standard, l'export tableur n'étant qu'un bouton de plus sur la liste affichée,
 * comme sur l'écran des postes (Phase 10).
 *
 * Aucune permission propre n'est inventée pour ce journal : le legacy le
 * réservait à l'ensemble des intervenants AXN (profil « ADM »), ce que
 * `manage clients` reproduit exactement.
 */
class JournalConnexionsController
{
    public function list(Request $request): View
    {
        Gate::authorize('manage clients');

        $listing = app(JournalConnexionsListing::class);

        return view('admin.clients.journal-connexions.list', $listing->viewData('connexions'));
    }

    /**
     * Export tableur des lignes affichées : les critères de recherche et de tri
     * sont relus dans la requête HTTP, exactement comme dans list().
     */
    public function export(): BinaryFileResponse
    {
        Gate::authorize('manage clients');

        $listing = app(JournalConnexionsListing::class);

        return Excel::download(
            new JournalConnexionsExport($listing),
            'journal-connexions-clients.xlsx',
        );
    }
}
