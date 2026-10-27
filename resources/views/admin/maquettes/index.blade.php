@extends('layouts.admin')
@section('content')
    <div class="row g-3">
        @foreach ($themes as $slug => $label)
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header"><span class="card-title">{{ $label }}</span></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($ecrans as $ecranSlug => $ecranLabel)
                            <li class="list-group-item">
                                <a href="{{ route('admin.maquettes.show', [$slug, $ecranSlug]) }}">{{ $ecranLabel }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
@endsection
