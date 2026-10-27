@extends('layouts.admin', [
    'title' => 'Remplacer et supprimer un modèle de poste',
    'titlePage' => 'Remplacer et supprimer un modèle de poste',
    'titlePageComplement' => e($modelePoste->libelleComplet()),
])

@section('content')
    <div class="card card-outline card-danger">
        <div class="card-body">
            <p>
                Ce modèle est archivé. Il est utilisé par <strong>{{ $nombreDeReferences }}</strong> enregistrement(s).
            </p>
            <form action="{{ route('admin.parameters.referentiel.modeles-postes.destroy', $modelePoste) }}" method="POST">
                @csrf
                @method('DELETE')
                @if ($nombreDeReferences > 0)
                    <div class="mb-3">
                        <label for="cible_id" class="form-label">
                            Réaffecter ces postes au modèle <x-required-field-marker />
                        </label>
                        <select name="cible_id" id="cible_id" class="form-select" required>
                            <option value=""></option>
                            @foreach ($cibles as $cible)
                                <option value="{{ $cible->id }}">{{ $cible->libelleComplet() }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            Le type de poste du modèle de remplacement peut différer de celui-ci : dans ce cas,
                            l’obligation d’écran des postes réaffectés change.
                        </div>
                    </div>
                @endif
                <div class="btn-group" role="group">
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-light fa-trash"></i>
                        {{ $nombreDeReferences > 0 ? 'Réaffecter puis supprimer' : 'Supprimer' }}
                    </button>
                    <x-btn-cancel :url="route('admin.parameters.referentiel.modeles-postes.archives')" />
                </div>
            </form>
        </div><!-- .card-body -->
    </div><!-- .card -->
@endsection
