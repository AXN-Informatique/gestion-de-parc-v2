@extends('layouts.admin', [
    'title' => 'Recherche de postes',
    'titlePage' => 'Recherche de postes',
    'titlePageComplement' => 'Tous clients confondus',
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <a href="{!! route('admin.clients.recherche-postes') !!}" class="btn btn-outline-secondary"
            title="Vider tous les critères de recherche">
            <i class="fa-light fa-arrow-rotate-left"></i> Réinitialiser
        </a>
        <a href="{!! route('admin.clients.list') !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour aux clients
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-recherche-postes-content-wrapper">
        {{-- Les critères sont la raison d'être de cet écran : contrairement aux
             autres listings, la ligne de recherche avancée n'est pas repliable. --}}
        <x-search-helpers::advanced-search :action="route('admin.clients.recherche-postes')">
            @include('admin.clients.partials.recherche-postes-table')
        </x-search-helpers::advanced-search>

        @if ($postes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $postes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.recherche-postes')"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $postes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-recherche-postes-content-wrapper -->
@endsection

@include('search-helpers::init-features')
