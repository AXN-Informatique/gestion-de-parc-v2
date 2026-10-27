@extends('layouts.admin', [
    'title' => 'Clients archivés',
    'titlePage' => 'Clients archivés',
    'titlePageComplement' => 'Clients retirés de la gestion courante, restaurables à tout moment',
])

@section('context-zone-first')
    <x-search-helpers::simple-search :action="route('admin.clients.archives')" />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-back-list :url="route('admin.clients.list', session('clients-qs', []))" />
    </div>
@endsection

@section('content')
    <div id="clients-archives-content-wrapper">
        <x-clients.listing-card :items="$clients" :action="route('admin.clients.archives')" :per-page-select="$perPageSelect" :per-page="$perPage">
            <x-search-helpers::advanced-search :action="route('admin.clients.archives')">
                @include('admin.clients.partials.archives-table')
            </x-search-helpers::advanced-search>
        </x-clients.listing-card>

    </div><!-- #clients-archives-content-wrapper -->
@endsection

@include('search-helpers::init-features')
