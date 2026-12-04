<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Clients;

use App\Exports\JournalConnexionsExport;
use App\Http\Listings\Clients\JournalConnexionsListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Journal des connexions à l'extranet client (legacy `suivi_clients_csv.php`).
 *
 * Écran transverse (tous les clients), donc hors `{client}`, sous `manage clients`.
 * Le legacy n'offrait qu'un export brut sur une table `logs` codée en dur. Ici la
 * source est `authentication_logs` (axn/laravel-authentication-logs, deux guards) :
 * listing filtrable, l'export tableur étant un bouton de plus. Pas de permission
 * propre : `manage clients` reproduit le profil « ADM » du legacy.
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
     * Export tableur des lignes affichées : critères de recherche et de tri relus dans
     * la requête, comme dans list().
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
