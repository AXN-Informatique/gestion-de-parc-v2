<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Http\Listings\Referentiel\ModelesPostesArchivesListing;
use App\Http\Listings\Referentiel\ModelesPostesListing;
use App\Http\Requests\Admin\Parameters\Referentiel\ModelePosteRequest;
use App\Models\Marque;
use App\Models\ModelePoste;
use App\Models\TypePoste;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Administration des modèles de postes (legacy `modele_poste.php`).
 *
 * Écarts assumés (ANALYSE-PARAMETRES.md § 6) :
 *  - D20 : type de poste obligatoire (le legacy laissait passer « Aucun », échec SQL) ;
 *  - D24 : unicité du triplet (marque, type, modèle) validée avant écriture ;
 *  - D21 : type modifiable après création, avec alerte sur l'obligation d'écran ;
 *  - D16 : marques et types actifs, plus la valeur courante.
 * Création et modification en modale (« sb-admin-parameter-modal »). Archivage soft delete.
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

        // RT-4d : marques et types archivés conservés s'ils sont la valeur courante d'une ligne
        // affichée. `pluck()` porte sur les lignes (Collection ou paginateur) ;
        // `collect($paginateur)` extrairait les métadonnées de pagination.
        $lignes = $viewData['modelesPostes'];

        $viewData['marques'] = Marque::options($lignes->pluck('marque_id')->all());
        $viewData['typesPostes'] = TypePoste::options($lignes->pluck('type_poste_id')->all());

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
     * Archivage d'un modèle de poste : retiré des listes de saisie et de la liste
     * principale (soft delete).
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
        return to_route(
            'admin.parameters.referentiel.modeles-postes.list',
            session('referentiel-modeles-postes-qs', []),
        );
    }
}
