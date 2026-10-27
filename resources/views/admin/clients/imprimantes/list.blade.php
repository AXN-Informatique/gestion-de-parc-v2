@extends('layouts.admin', [
    'title' => 'Imprimantes',
    'titlePage' => 'Imprimantes',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.imprimantes.list', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.imprimantes.create', $client)"
            title="Ajouter une imprimante" />
        <x-btn-archives :url="route('admin.clients.imprimantes.archives', $client)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $imprimantesArchivees }}</span>
            </x-slot>
        </x-btn-archives>
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div id="clients-imprimantes-list-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.imprimantes.list', $client)">
            @include('admin.clients.imprimantes.partials.list-table')
        </x-search-helpers::advanced-search>

        @if ($imprimantes instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $imprimantes->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.imprimantes.list', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $imprimantes->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-imprimantes-list-content-wrapper -->
@endsection

@include('search-helpers::init-features')
