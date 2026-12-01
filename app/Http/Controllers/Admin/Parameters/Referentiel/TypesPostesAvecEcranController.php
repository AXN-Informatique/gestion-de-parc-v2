<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Parameters\Referentiel;

use App\Models\TypePoste;
use App\Models\TypePosteAvecEcran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Administration de la liste blanche des types de postes exigeant un écran
 * (legacy `type_poste_avec_ecran`, qui n'avait aucune interface : R-TPE-2).
 *
 * D26 : l'écran est créé en 2.0, car cette donnée pilote le calcul de
 * `fiche_complete` (R-TPE-1) et n'était modifiable qu'en SQL manuel — origine des
 * anomalies constatées (ligne « Notebook » supprimée hors changelog, types de
 * postes homonymes au comportement divergent).
 */
class TypesPostesAvecEcranController
{
    public function list(): View
    {
        Gate::authorize('viewAny', TypePosteAvecEcran::class);

        return view('admin.parameters.referentiel.types-postes-avec-ecran.list', [
            'typesPostes' => TypePoste::query()
                ->ordonnes()
                ->withCount(['modelesPostes', 'typesPostesAvecEcran'])
                ->get(),
        ]);
    }

    public function store(TypePoste $typePoste): RedirectResponse
    {
        Gate::authorize('create', TypePosteAvecEcran::class);

        TypePosteAvecEcran::query()->firstOrCreate(['type_poste_id' => $typePoste->id]);

        notify()->success('Ce type de poste exige désormais au moins un écran.');

        return back();
    }

    public function destroy(TypePoste $typePoste): RedirectResponse
    {
        $inscription = TypePosteAvecEcran::query()
            ->where('type_poste_id', $typePoste->id)
            ->firstOrFail();

        Gate::authorize('delete', $inscription);

        $inscription->delete();

        notify()->success('Ce type de poste n’exige plus d’écran.');

        return back();
    }
}
