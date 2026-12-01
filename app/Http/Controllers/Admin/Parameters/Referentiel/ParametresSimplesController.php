<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Enums\TypeParametreSimple;
use App\Http\Listings\Referentiel\ParametresSimplesArchivesListing;
use App\Http\Listings\Referentiel\ParametresSimplesListing;
use App\Http\Requests\Admin\Parameters\Referentiel\ParametreSimpleRequest;
use App\Models\ParametreSimple;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/**
 * Administration des paramètres simples du référentiel (marques, types de postes,
 * états de tâche…) : un seul contrôleur pour les quatorze paramètres, le
 * paramètre courant venant de l'URL (App\Enums\TypeParametreSimple).
 *
 * Écarts assumés par rapport au legacy `liste.php` (ANALYSE-PARAMETRES.md § 6) :
 *  - un écran par paramètre, là où le legacy mêlait toutes les familles dans une
 *    seule liste de 672 lignes ;
 *  - D42 : création et modification en modale depuis la liste (pattern
 *    « sb-admin-parameter-modal » du générateur de CRUD AXN), ordre réglé par
 *    glisser-déposer (option « sortable » du même pattern) ;
 *  - la dépréciation d'un élément passe par l'archivage (soft delete) et non plus
 *    par un indicateur `actif` ;
 *  - RT-2 : la validation serveur remplace l'absence d'erreur du legacy (RT-3/D40).
 */
class ParametresSimplesController
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function list(TypeParametreSimple $parametre, Request $request): View
    {
        $modele = $parametre->modele();

        Gate::authorize('viewAny', $modele);

        $request->session()->put($this->cleSession($parametre), $request->query());

        $listing = new ParametresSimplesListing(new $modele, $request);

        return view('admin.parameters.referentiel.parametres-simples.list', $listing->viewData('elements', [
            'parametre' => $parametre,
            // Instance vierge pour la modale de création.
            'element' => new $modele,
            'elementsArchives' => $modele::onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des éléments archivés.
     */
    public function archives(TypeParametreSimple $parametre, Request $request): View
    {
        $modele = $parametre->modele();

        Gate::authorize('viewAny', $modele);

        $listing = new ParametresSimplesArchivesListing(new $modele, $request);

        return view('admin.parameters.referentiel.parametres-simples.archives', $listing->viewData('elements', [
            'parametre' => $parametre,
        ]));
    }

    public function store(TypeParametreSimple $parametre, ParametreSimpleRequest $request): RedirectResponse
    {
        $modele = $parametre->modele();

        Gate::authorize('create', $modele);

        // RT-4b : un élément est toujours créé actif (D7). Il prend place en fin de
        // liste ; le glisser-déposer permet ensuite de le repositionner.
        $modele::create([
            ...$request->validated(),
            'ordre' => (int) $modele::withTrashed()->max('ordre') + 1,
        ]);

        notify()->success('L’élément a été créé.');

        return $this->retourListe($parametre);
    }

    public function update(TypeParametreSimple $parametre, int $element, ParametreSimpleRequest $request): RedirectResponse
    {
        $item = $this->trouver($parametre, $element);

        Gate::authorize('update', $item);

        $item->update($request->validated());

        notify()->success('L’élément a été modifié.');

        return $this->retourListe($parametre);
    }

    /**
     * Enregistre l'ordre issu du glisser-déposer : la liste complète des
     * identifiants actifs, dans leur nouvel ordre.
     */
    public function sort(TypeParametreSimple $parametre, Request $request): JsonResponse
    {
        $modele = $parametre->modele();

        Gate::authorize('create', $modele);

        $validated = $request->validate([
            'sort' => ['required', 'array'],
            'sort.*' => ['integer'],
        ]);

        $ids = array_map(intval(...), $validated['sort']);

        DB::transaction(function () use ($modele, $ids): void {
            foreach ($ids as $position => $id) {
                $modele::query()->findOrFail($id)->update(['ordre' => $position + 1]);
            }
        });

        return response()->json([
            'message' => 'L’ordre a été enregistré.',
        ]);
    }

    /**
     * Archivage d'un élément : il disparaît des listes de saisie et de la liste
     * principale, sans être supprimé (soft delete).
     */
    public function archive(TypeParametreSimple $parametre, int $element): RedirectResponse
    {
        $item = $this->trouver($parametre, $element);

        Gate::authorize('update', $item);

        $item->delete();

        notify()->success('L’élément a été archivé.');

        return back();
    }

    public function restore(TypeParametreSimple $parametre, int $element): RedirectResponse
    {
        $item = $this->trouver($parametre, $element, avecArchives: true);

        Gate::authorize('update', $item);

        $item->restore();

        notify()->success('L’élément a été restauré.');

        return back();
    }

    /**
     * Formulaire de réaffectation puis suppression (workflow RT-5).
     */
    public function replaceForm(TypeParametreSimple $parametre, int $element): View
    {
        $item = $this->trouver($parametre, $element, avecArchives: true);

        Gate::authorize('remplacer', $item);

        return view('admin.parameters.referentiel.parametres-simples.replace', [
            'parametre' => $parametre,
            'element' => $item,
            'cibles' => $this->remplacement->ciblesDeRemplacement($item),
            'nombreDeReferences' => $this->remplacement->nombreDeReferences($item),
            'referencesParTable' => $this->remplacement->referencesParTable($item),
        ]);
    }

    /**
     * Réaffectation en masse puis suppression, en une seule opération (D41).
     */
    public function destroy(TypeParametreSimple $parametre, int $element, Request $request): RedirectResponse
    {
        $item = $this->trouver($parametre, $element, avecArchives: true);

        Gate::authorize('remplacer', $item);

        $cibleId = $request->integer('cible_id') ?: null;

        try {
            $this->remplacement->remplacerEtSupprimer($item, $cibleId);
        } catch (RuntimeException $runtimeException) {
            notify()->error(e($runtimeException->getMessage()));

            return back();
        }

        notify()->success('L’élément a été supprimé.');

        return $this->retourListe($parametre);
    }

    private function trouver(TypeParametreSimple $parametre, int $id, bool $avecArchives = false): ParametreSimple
    {
        $query = $parametre->modele()::query();

        if ($avecArchives) {
            $query->withTrashed();
        }

        return $query->findOrFail($id);
    }

    private function cleSession(TypeParametreSimple $parametre): string
    {
        return 'referentiel-'.$parametre->value.'-qs';
    }

    /**
     * Retour à la liste, recherche de l'utilisateur conservée.
     */
    private function retourListe(TypeParametreSimple $parametre): RedirectResponse
    {
        return redirect()->route(
            'admin.parameters.referentiel.parametres-simples.list',
            ['parametre' => $parametre, ...session($this->cleSession($parametre), [])],
        );
    }
}
