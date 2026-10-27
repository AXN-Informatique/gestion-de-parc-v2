@extends('layouts.admin', [
    'title' => 'Éléments télécom archivés',
    'titlePage' => 'Éléments télécom archivés',
    'titlePageComplement' => e($client->raison_sociale),
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.elements-telecom.archives', $client)" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.elements-telecom.list', ['client' => $client] + session('clients-elements-telecom-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-elements-telecom-archives-content-wrapper">
        <x-search-helpers::advanced-search :action="route('admin.clients.elements-telecom.archives', $client)">
            @include('admin.clients.elements-telecom.partials.archives-table')
        </x-search-helpers::advanced-search>

        @if ($elementsTelecom instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="d-flex align-items-center">
                @if ($perPageSelect && $elementsTelecom->total() > min($perPageSelect))
                    <div class="me-3 mb-3">
                        <x-search-helpers::per-page-select
                            :action="route('admin.clients.elements-telecom.archives', $client)"
                            :options="$perPageSelect"
                            :current="$perPage" />
                    </div>
                @endif
                <div class="ms-auto">
                    {!! $elementsTelecom->links() !!}
                </div>
            </div>
        @endif
    </div><!-- #clients-elements-telecom-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
