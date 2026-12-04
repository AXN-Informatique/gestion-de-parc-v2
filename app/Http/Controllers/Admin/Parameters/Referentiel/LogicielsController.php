<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Http\Listings\Referentiel\LogicielsArchivesListing;
use App\Http\Listings\Referentiel\LogicielsListing;
use App\Http\Requests\Admin\Parameters\Referentiel\LogicielRequest;
use App\Models\EditeurLogiciel;
use App\Models\Logiciel;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Administration du catalogue des logiciels (legacy `logiciel.php`,
 * `logiciel_pop.php`, `modif_logiciel_pop.php`).
 *
 * Catalogue global ; les licences d'un client relèvent de `ClientsLogicielsController`.
 * Fin de vie selon le workflow RT-5 (archiver, réaffecter les licences, supprimer),
 * délégué à un service. Création et modification en modale (pattern
 * « sb-admin-parameter-modal »). Archivage soft delete, plus d'indicateur `actif`.
 */
class LogicielsController
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function list(LogicielsListing $listing, Request $request): View
    {
        Gate::authorize('viewAny', Logiciel::class);

        $request->session()->put('referentiel-logiciels-qs', $request->query());

        $viewData = $listing->viewData('logiciels', [
            // Instance vierge pour la modale de création.
            'logiciel' => new Logiciel,
            'logicielsArchives' => Logiciel::onlyTrashed()->count(),
        ]);

        // RT-4d : éditeurs archivés conservés s'ils sont la valeur courante d'une ligne affichée.
        // `pluck()` porte sur les lignes (Collection ou paginateur) ; `collect($paginateur)`
        // extrairait les métadonnées de pagination.
        $viewData['editeurs'] = EditeurLogiciel::options($viewData['logiciels']->pluck('editeur_id')->all(),
        );

        return view('admin.parameters.referentiel.logiciels.list', $viewData);
    }

    /**
     * Liste des logiciels archivés.
     */
    public function archives(LogicielsArchivesListing $listing): View
    {
        Gate::authorize('viewAny', Logiciel::class);

        return view('admin.parameters.referentiel.logiciels.archives', $listing->viewData('logiciels'));
    }

    public function store(LogicielRequest $request): RedirectResponse
    {
        Gate::authorize('create', Logiciel::class);

        Logiciel::create($request->validated());

        notify()->success('Le logiciel a été créé.');

        return $this->retourListe();
    }

    public function update(Logiciel $logiciel, LogicielRequest $request): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->update($request->validated());

        notify()->success('Le logiciel a été modifié.');

        return $this->retourListe();
    }

    /**
     * Archivage d'un logiciel : retiré du catalogue de saisie et de la liste principale
     * (soft delete).
     */
    public function archive(Logiciel $logiciel): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->delete();

        notify()->success('Le logiciel a été archivé.');

        return back();
    }

    public function restore(Logiciel $logiciel): RedirectResponse
    {
        Gate::authorize('update', $logiciel);

        $logiciel->restore();

        notify()->success('Le logiciel a été restauré.');

        return back();
    }

    public function replaceForm(Logiciel $logiciel): View
    {
        Gate::authorize('remplacer', $logiciel);

        return view('admin.parameters.referentiel.logiciels.replace', [
            'logiciel' => $logiciel,
            'cibles' => $this->remplacement->ciblesDeRemplacement($logiciel),
            'nombreDeReferences' => $this->remplacement->nombreDeReferences($logiciel),
        ]);
    }

    public function destroy(Logiciel $logiciel, Request $request): RedirectResponse
    {
        Gate::authorize('remplacer', $logiciel);

        $cibleId = $request->integer('cible_id') ?: null;

        try {
            $this->remplacement->remplacerEtSupprimer($logiciel, $cibleId);
        } catch (RuntimeException $runtimeException) {
            notify()->error(e($runtimeException->getMessage()));

            return back();
        }

        notify()->success('Le logiciel a été supprimé.');

        return $this->retourListe();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(): RedirectResponse
    {
        return to_route(
            'admin.parameters.referentiel.logiciels.list',
            session('referentiel-logiciels-qs', []),
        );
    }
}
