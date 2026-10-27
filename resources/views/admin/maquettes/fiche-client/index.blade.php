@extends('layouts.admin')
@section('content')
    <div class="row g-3">
        @foreach ($variantes as $slug => $label)
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header"><span class="card-title">{{ $label }}</span></div>
                    <div class="card-body">
                        <a href="{{ route('admin.maquettes.fiche-client.show', [$slug, $client]) }}">Voir la maquette</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
