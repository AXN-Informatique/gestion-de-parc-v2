<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Enums\FamilleListe;
use App\Http\Listings\Referentiel\ListesArchivesListing;
use App\Http\Listings\Referentiel\ListesListing;
use App\Http\Requests\Admin\Parameters\Referentiel\ListeRequest;
use App\Models\Liste;
use App\Services\Parametres\RemplacementReferentielService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/**
 * Administration de la table générique des listes (legacy `liste.php`).
 *
 * Écarts assumés par rapport au legacy (ANALYSE-PARAMETRES.md § 6) :
 *  - D35 : liste paginée, recherchable et triable (le legacy affichait les 672
 *    lignes d'un bloc, sans pagination) ;
 *  - D42 : plus de popup ni de resoumission du formulaire parent ; création et
 *    modification en modale depuis la liste (pattern « sb-admin-parameter-modal »
 *    du générateur de CRUD AXN) ;
 *  - la dépréciation d'un élément passe par l'archivage (soft delete) et non plus
 *    par un indicateur `actif` ;
 *  - RT-2 : le legacy déclenchait l'enregistrement sur la présence d'un champ
 *    pivot dans le POST, et n'affichait aucune erreur si ce champ était vide ;
 *    la validation serveur remplace ce comportement silencieux (RT-3/D40).
 */
class ListesController
{
    public function __construct(
        private readonly RemplacementReferentielService $remplacement,
    ) {}

    public function list(ListesListing $listing, Request $request): View
    {
        Gate::authorize('viewAny', Liste::class);

        $request->session()->put('referentiel-listes-qs', $request->query());

        return view('admin.parameters.referentiel.listes.list', $listing->viewData('listes', [
            'familles' => FamilleListe::options(),
            // Instance vierge pour la modale de création.
            'liste' => new Liste,
            'listesArchives' => Liste::onlyTrashed()->count(),
        ]));
    }

    /**
     * Liste des éléments archivés.
     */
    public function archives(ListesArchivesListing $listing): View
    {
        Gate::authorize('viewAny', Liste::class);

        return view('admin.parameters.referentiel.listes.archives', $listing->viewData('listes', [
            'familles' => FamilleListe::options(),
        ]));
    }

    public function store(ListeRequest $request): RedirectResponse
    {
        Gate::authorize('create', Liste::class);

        // RT-4b : le legacy n'insérait jamais l'indicateur d'activité, un item
        // était donc toujours créé actif. Comportement conservé (D7).
        Liste::create($request->validated());

        notify()->success('L’élément de liste a été créé.');

        return $this->retourListe();
    }

    public function update(Liste $liste, ListeRequest $request): RedirectResponse
    {
        Gate::authorize('update', $liste);

        $donnees = $request->validated();

        // D9 : la famille n'est modifiable que si l'item n'est plus référencé. La
        // garde n'est évaluée que si la famille change réellement : la modale est
        // rendue pour chaque ligne de la liste, elle ne peut pas porter le résultat
        // de ce contrôle (un comptage par table référençante et par ligne).
        $familleChangee = isset($donnees['famille'])
            && $donnees['famille'] !== $liste->famille->value;

        if ($familleChangee && ! Gate::allows('modifierFamille', $liste)) {
            unset($donnees['famille']);

            notify()->warning(
                'La famille n’a pas été modifiée : cet élément est utilisé, ou son utilisation ne peut pas '
                .'être vérifiée tant que les tables d’inventaire ne sont pas migrées.'
            );
        }

        $liste->update($donnees);

        notify()->success('L’élément de liste a été modifié.');

        return $this->retourListe();
    }

    /**
     * Archivage d'un élément : il disparaît des listes de saisie et de la liste
     * principale, sans être supprimé (soft delete).
     */
    public function archive(Liste $liste): RedirectResponse
    {
        Gate::authorize('update', $liste);

        $liste->delete();

        notify()->success('L’élément de liste a été archivé.');

        return back();
    }

    public function restore(Liste $liste): RedirectResponse
    {
        Gate::authorize('update', $liste);

        $liste->restore();

        notify()->success('L’élément de liste a été restauré.');

        return back();
    }

    /**
     * Formulaire de réaffectation puis suppression (workflow RT-5).
     */
    public function replaceForm(Liste $liste): View
    {
        Gate::authorize('remplacer', $liste);

        return view('admin.parameters.referentiel.listes.replace', [
            'liste' => $liste,
            'cibles' => $this->remplacement->ciblesDeRemplacement($liste),
            'nombreDeReferences' => $this->remplacement->nombreDeReferences($liste),
        ]);
    }

    /**
     * Réaffectation en masse puis suppression, en une seule opération (D41).
     */
    public function destroy(Liste $liste, Request $request): RedirectResponse
    {
        Gate::authorize('remplacer', $liste);

        $cibleId = $request->integer('cible_id') ?: null;

        try {
            $this->remplacement->remplacerEtSupprimer($liste, $cibleId);
        } catch (RuntimeException $runtimeException) {
            notify()->error(e($runtimeException->getMessage()));

            return back();
        }

        notify()->success('L’élément de liste a été supprimé.');

        return $this->retourListe();
    }

    /**
     * Retour à la liste, filtres et pagination de l'utilisateur conservés.
     */
    private function retourListe(): RedirectResponse
    {
        return redirect()->route(
            'admin.parameters.referentiel.listes.list',
            session('referentiel-listes-qs', []),
        );
    }
}
