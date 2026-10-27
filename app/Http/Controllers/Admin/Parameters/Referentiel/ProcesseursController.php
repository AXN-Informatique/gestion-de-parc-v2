<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Http\Listings\Referentiel\ProcesseursArchivesListing;
use App\Http\Listings\Referentiel\ProcesseursListing;
use App\Http\Requests\Admin\Parameters\Referentiel\ProcesseurRequest;
use App\Models\Processeur;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/**
 * Administration des processeurs (legacy `processeur.php`).
 *
 * D15 : `compatible_windows_11` devient saisissable dès la création — le legacy
 * imposait de créer puis modifier (R04-1), sans que ce soit une règle métier.
 *
 * Création et modification se font en modale depuis la liste (pattern
 * « sb-admin-parameter-modal » du générateur de CRUD AXN) : il n'y a plus de page
 * dédiée. La dépréciation d'un processeur passe par l'archivage (soft delete) et
 * non plus par un indicateur `actif`.
 */
class ProcesseursController
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function list(ProcesseursListing $listing, Request $request): View
    {
        Gate::authorize('viewAny', Processeur::class);

        $request->session()->put('referentiel-processeurs-qs', $request->query());

        return view('admin.parameters.referentiel.processeurs.list', $listing->viewData('processeurs', [
            // Instance vierge pour la modale de création.
            'processeur' => new Processeur,
            'processeursArchives' => Processeur::onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des processeurs archivés.
     */
    public function archives(ProcesseursArchivesListing $listing): View
    {
        Gate::authorize('viewAny', Processeur::class);

        return view('admin.parameters.referentiel.processeurs.archives', $listing->viewData('processeurs'));
    }

    public function store(ProcesseurRequest $request): RedirectResponse
    {
        Gate::authorize('create', Processeur::class);

        Processeur::create($request->validated());

        notify()->success('Le processeur a été créé.');

        return $this->retourListe();
    }

    public function update(Processeur $processeur, ProcesseurRequest $request): RedirectResponse
    {
        Gate::authorize('update', $processeur);

        $processeur->update($request->validated());

        notify()->success('Le processeur a été modifié.');

        return $this->retourListe();
    }

    /**
     * Archivage d'un processeur : il disparaît des listes de saisie et de la liste
     * principale, sans être supprimé (soft delete).
     */
    public function archive(Processeur $processeur): RedirectResponse
    {
        Gate::authorize('update', $processeur);

        $processeur->delete();

        notify()->success('Le processeur a été archivé.');

        return back();
    }

    public function restore(Processeur $processeur): RedirectResponse
    {
        Gate::authorize('update', $processeur);

        $processeur->restore();

        notify()->success('Le processeur a été restauré.');

        return back();
    }

    public function replaceForm(Processeur $processeur): View
    {
        Gate::authorize('remplacer', $processeur);

        return view('admin.parameters.referentiel.processeurs.replace', [
            'processeur' => $processeur,
            'cibles' => $this->remplacement->ciblesDeRemplacement($processeur),
            'nombreDeReferences' => $this->remplacement->nombreDeReferences($processeur),
        ]);
    }

    public function destroy(Processeur $processeur, Request $request): RedirectResponse
    {
        Gate::authorize('remplacer', $processeur);

        $cibleId = $request->integer('cible_id') ?: null;

        try {
            $this->remplacement->remplacerEtSupprimer($processeur, $cibleId);
        } catch (RuntimeException $runtimeException) {
            notify()->error(e($runtimeException->getMessage()));

            return back();
        }

        notify()->success('Le processeur a été supprimé.');

        return $this->retourListe();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(): RedirectResponse
    {
        return redirect()->route(
            'admin.parameters.referentiel.processeurs.list',
            session('referentiel-processeurs-qs', []),
        );
    }
}
