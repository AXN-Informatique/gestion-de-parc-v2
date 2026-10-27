<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Enums\FamilleListe;
use App\Http\Listings\Referentiel\LogicielsArchivesListing;
use App\Http\Listings\Referentiel\LogicielsListing;
use App\Http\Requests\Admin\Parameters\Referentiel\LogicielRequest;
use App\Models\Liste;
use App\Models\Logiciel;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/**
 * Administration du catalogue des logiciels (legacy `logiciel.php`,
 * `logiciel_pop.php` et `modif_logiciel_pop.php`).
 *
 * Catalogue global partagé par tous les clients : les licences détenues par un
 * client précis relèvent de `ClientsLogicielsController`.
 *
 * La fin de vie d'un logiciel suit le workflow RT-5 du référentiel (archiver,
 * réaffecter les licences clientes, supprimer), délégué au service dédié — là où
 * le legacy le réimplémentait dans une popup, avec un contrôle « encore actif ? »
 * fait sur un paramètre GET plutôt que sur l'état réel en base.
 *
 * Création et modification se font en modale depuis la liste (pattern
 * « sb-admin-parameter-modal » du générateur de CRUD AXN) : il n'y a plus de page
 * dédiée. La dépréciation passe par l'archivage (soft delete) et non plus par un
 * indicateur `actif`.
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

        // RT-4d : les éditeurs archivés restent proposés lorsqu'ils sont la valeur
        // courante d'une des lignes affichées, dont la modale de modification est
        // rendue avec la liste.
        // `pluck()` porte sur les lignes, qu'il s'agisse d'une Collection ou d'un
        // paginateur (qui délègue à sa collection) — `collect($paginateur)` en
        // extrairait au contraire les métadonnées de pagination.
        $viewData['editeurs'] = Liste::optionsPour(
            FamilleListe::EditeurLogiciel,
            $viewData['logiciels']->pluck('editeur_id')->all(),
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
     * Archivage d'un logiciel : il disparaît du catalogue proposé à la saisie et
     * de la liste principale, sans être supprimé (soft delete).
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
        return redirect()->route(
            'admin.parameters.referentiel.logiciels.list',
            session('referentiel-logiciels-qs', []),
        );
    }
}
