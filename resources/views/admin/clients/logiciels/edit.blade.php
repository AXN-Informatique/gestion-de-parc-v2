@extends('layouts.admin', [
    'title' => 'Modifier une licence',
    'titlePage' => 'Modifier une licence',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($clientLogiciel->logiciel?->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.logiciels.create', $client)"
            title="Ajouter une licence" />
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <form action="{{ route('admin.clients.logiciels.update', [$client, $clientLogiciel]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.logiciels.partials.form')
    </form>

    {{-- Postes sur lesquels la licence est installée (legacy `clt_logiciel.php`,
         qui séparait postes actifs et inactifs). L'association elle-même se pilote
         depuis la fiche poste, cet encart est en lecture seule. --}}
    <div class="card card-outline card-primary mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">
                <i class="fa-light fa-desktop"></i> Postes équipés
                <span class="badge text-bg-secondary">{{ $clientLogiciel->postes->count() }}</span>
            </h2>
        </div>
        <div class="card-body">
            @if ($clientLogiciel->postes->isEmpty())
                <p class="text-body-secondary mb-0">Cette licence n’est installée sur aucun poste.</p>
            @else
                <p class="text-body-secondary">
                    L’installation se gère depuis la fiche du poste concerné.
                </p>
                <ul class="list-unstyled mb-0">
                    @foreach ($clientLogiciel->postes->sortBy('nom') as $poste)
                        <li @class(['mb-1', 'text-body-secondary' => ! $poste->actif])>
                            <a href="{!! route('admin.clients.postes.edit', [$client, $poste]) !!}">{{ $poste->nom }}</a>
                            @if ($poste->site)
                                <span class="text-body-secondary">— {{ $poste->site->nom }}</span>
                            @endif
                            @unless ($poste->actif)
                                <span class="badge text-bg-warning">Inactif</span>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </div><!-- .card-body -->
    </div><!-- .card -->
@endsection
