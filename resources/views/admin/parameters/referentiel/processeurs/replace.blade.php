@extends('layouts.admin', [
    'title' => 'Remplacer et supprimer un processeur',
    'titlePage' => 'Remplacer et supprimer un processeur',
    'titlePageComplement' => e($processeur->nom),
])

@section('content')
    <div class="card card-outline card-danger">
        <div class="card-body">
            <p>
                Ce processeur est archivé. Il est utilisé par <strong>{{ $nombreDeReferences }}</strong> enregistrement(s).
            </p>
            <form action="{{ route('admin.parameters.referentiel.processeurs.destroy', $processeur) }}" method="POST">
                @csrf
                @method('DELETE')
                @if ($nombreDeReferences > 0)
                    <div class="mb-3">
                        <label for="cible_id" class="form-label">
                            Réaffecter ces enregistrements à <x-required-field-marker />
                        </label>
                        <select name="cible_id" id="cible_id" class="form-select" required>
                            <option value=""></option>
                            @foreach ($cibles as $cible)
                                <option value="{{ $cible->id }}">{{ $cible->libelleComplet() }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            La réaffectation et la suppression sont réalisées en une seule opération.
                        </div>
                    </div>
                @endif
                <div class="btn-group" role="group">
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-light fa-trash"></i>
                        {{ $nombreDeReferences > 0 ? 'Réaffecter puis supprimer' : 'Supprimer' }}
                    </button>
                    <x-btn-cancel :url="route('admin.parameters.referentiel.processeurs.archives')" />
                </div>
            </form>
        </div><!-- .card-body -->
    </div><!-- .card -->
@endsection
