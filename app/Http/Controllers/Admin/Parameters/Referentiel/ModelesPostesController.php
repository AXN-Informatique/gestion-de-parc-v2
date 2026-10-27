<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Enums\FamilleListe;
use App\Http\Listings\Referentiel\ModelesPostesArchivesListing;
use App\Http\Listings\Referentiel\ModelesPostesListing;
use App\Http\Requests\Admin\Parameters\Referentiel\ModelePosteRequest;
use App\Models\Liste;
use App\Models\ModelePoste;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/**
 * Administration des modèles de postes (legacy `modele_poste.php`).
 *
 * Écarts assumés (ANALYSE-PARAMETRES.md § 6) :
 *  - D20 : le type de poste devient obligatoire côté serveur — le legacy laissait
 *    passer « Aucun », ce qui produisait un échec SQL brut (colonne NOT NULL) ;
 *  - D24 : l'unicité du triplet (marque, type, modèle) est validée avant écriture,
 *    au lieu de laisser remonter l'erreur MySQL 1062 ;
 *  - D21 : le type de poste reste modifiable après création (comportement legacy),
 *    mais l'écran signale l'impact sur l'obligation d'écran des postes rattachés ;
 *  - D16 : les listes de marques et de types n'affichent que les items actifs,
 *    plus la valeur courante (le legacy divergeait entre page et popup).
 *
 * Création et modification se font en modale depuis la liste (pattern
 * « sb-admin-parameter-modal » du générateur de CRUD AXN) : il n'y a plus de page
 * dédiée. La dépréciation passe par l'archivage (soft delete) et non plus par un
 * indicateur `actif`.
 */
class ModelesPostesController
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function list(ModelesPostesListing $listing, Request $request): View
    {
        Gate::authorize('viewAny', ModelePoste::class);

        $request->session()->put('referentiel-modeles-postes-qs', $request->query());

        $viewData = $listing->viewData('modelesPostes', [
            // Instance vierge pour la modale de création.
            'modelePoste' => new ModelePoste,
            'modelesPostesArchives' => ModelePoste::onlyTrashed()->count(),
        ]);

        // RT-4d : les marques et types archivés restent proposés lorsqu'ils sont la
        // valeur courante d'une des lignes affichées, dont la modale de
        // modification est rendue avec la liste.
        // `pluck()` porte sur les lignes, qu'il s'agisse d'une Collection ou d'un
        // paginateur (qui délègue à sa collection) — `collect($paginateur)` en
        // extrairait au contraire les métadonnées de pagination.
        $lignes = $viewData['modelesPostes'];

        $viewData['marques'] = Liste::optionsPour(FamilleListe::Marque, $lignes->pluck('marque_id')->all());
        $viewData['typesPostes'] = Liste::optionsPour(FamilleListe::TypePoste, $lignes->pluck('type_poste_id')->all());

        return view('admin.parameters.referentiel.modeles-postes.list', $viewData);
    }

    /**
     * Liste des modèles de postes archivés.
     */
    public function archives(ModelesPostesArchivesListing $listing): View
    {
        Gate::authorize('viewAny', ModelePoste::class);

        return view('admin.parameters.referentiel.modeles-postes.archives', $listing->viewData('modelesPostes'));
    }

    public function store(ModelePosteRequest $request): RedirectResponse
    {
        Gate::authorize('create', ModelePoste::class);

        ModelePoste::create($request->validated());

        notify()->success('Le modèle de poste a été créé.');

        return $this->retourListe();
    }

    public function update(ModelePoste $modelePoste, ModelePosteRequest $request): RedirectResponse
    {
        Gate::authorize('update', $modelePoste);

        $modelePoste->update($request->validated());

        notify()->success('Le modèle de poste a été modifié.');

        return $this->retourListe();
    }

    /**
     * Archivage d'un modèle de poste : il disparaît des listes de saisie et de la
     * liste principale, sans être supprimé (soft delete).
     */
    public function archive(ModelePoste $modelePoste): RedirectResponse
    {
        Gate::authorize('update', $modelePoste);

        $modelePoste->delete();

        notify()->success('Le modèle de poste a été archivé.');

        return back();
    }

    public function restore(ModelePoste $modelePoste): RedirectResponse
    {
        Gate::authorize('update', $modelePoste);

        $modelePoste->restore();

        notify()->success('Le modèle de poste a été restauré.');

        return back();
    }

    public function replaceForm(ModelePoste $modelePoste): View
    {
        Gate::authorize('remplacer', $modelePoste);

        return view('admin.parameters.referentiel.modeles-postes.replace', [
            'modelePoste' => $modelePoste,
            'cibles' => $this->remplacement->ciblesDeRemplacement($modelePoste),
            'nombreDeReferences' => $this->remplacement->nombreDeReferences($modelePoste),
        ]);
    }

    public function destroy(ModelePoste $modelePoste, Request $request): RedirectResponse
    {
        Gate::authorize('remplacer', $modelePoste);

        $cibleId = $request->integer('cible_id') ?: null;

        try {
            $this->remplacement->remplacerEtSupprimer($modelePoste, $cibleId);
        } catch (RuntimeException $runtimeException) {
            notify()->error(e($runtimeException->getMessage()));

            return back();
        }

        notify()->success('Le modèle de poste a été supprimé.');

        return $this->retourListe();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(): RedirectResponse
    {
        return redirect()->route(
            'admin.parameters.referentiel.modeles-postes.list',
            session('referentiel-modeles-postes-qs', []),
        );
    }
}
