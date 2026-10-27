@extends('layouts.admin', [
    'title' => 'Utilisateurs archivés',
    'titlePage' => 'Utilisateurs archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.utilisateurs.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.utilisateurs.list', ['client' => $client] + session('clients-utilisateurs-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-utilisateurs-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.utilisateurs.archives', $client)">
            @include('admin.clients.utilisateurs.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($utilisateurs instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $utilisateurs->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.utilisateurs.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $utilisateurs->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-utilisateurs-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
