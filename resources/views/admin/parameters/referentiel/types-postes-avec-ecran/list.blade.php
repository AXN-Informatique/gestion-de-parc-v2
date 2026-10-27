@extends('layouts.admin', [
    'title' => 'Types de postes exigeant un écran',
    'titlePage' => 'Types de postes exigeant un écran',
    'titlePageComplement' => 'Pour ces types de postes, la fiche d’un poste n’est complète que s’il a au moins un écran',
])

@section('content')
    <div class="alert alert-info">
        Cette liste blanche n’était modifiable qu’en SQL dans l’application d’origine. Elle ne conditionne aucune saisie :
        elle n’intervient que dans le calcul de l’indicateur « fiche complète » d’un poste.
    </div>

    <div class="table-responsive">
        <table class="table table-hover bg-white border">
            <thead>
                <tr class="text-nowrap">
                    <th scope="col">Type de poste</th>
                    <th scope="col">Modèles de postes rattachés</th>
                    <th scope="col">Écran exigé</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody class="align-middle">
                @forelse ($typesPostes as $typePoste)
                    @php($exige = $typePoste->types_postes_avec_ecran_count > 0)
                    {{-- Les types de postes archivés ne sont plus listés : le scope
                         global d'archivage les exclut de la requête du contrôleur. --}}
                    <tr>
                        <td>{{ $typePoste->libelle }}</td>
                        <td>{{ $typePoste->modeles_postes_par_type_count }}</td>
                        <td>
                            @if ($exige)
                                <i class="fa-light fa-check text-success" title="Écran exigé"></i>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($exige)
                                <form action="{{ route('admin.parameters.referentiel.types-postes-avec-ecran.destroy', $typePoste) }}"
                                    method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Ne plus exiger d’écran</button>
                                </form>
                            @else
                                <form action="{{ route('admin.parameters.referentiel.types-postes-avec-ecran.store', $typePoste) }}"
                                    method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Exiger un écran</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-body-secondary">Aucun type de poste dans le référentiel.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div><!-- .table-responsive -->
@endsection
