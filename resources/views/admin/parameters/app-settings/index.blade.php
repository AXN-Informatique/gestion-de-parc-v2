@extends('layouts.admin', [
    'title' => trans('navigation.app-settings'),
])

@section('content')

    <div class="card card-outline-tabs card-primary">
        <div class="card-header">
            <ul class="nav nav-tabs">
                @can('manage app-settings coordonnees')
                    <li class="nav-item">
                        <a class="nav-link @if($activeTab === 'coordonnees') active @endif"
                           href="{{ route('admin.parameters.app-settings.coordonnees.edit') }}">
                            Coordonnées
                        </a>
                    </li>
                @endcan
                @can('manage app-settings contacts')
                    <li class="nav-item">
                        <a class="nav-link @if($activeTab === 'contacts') active @endif"
                           href="{{ route('admin.parameters.app-settings.contacts.edit') }}">
                            Contacts
                        </a>
                    </li>
                @endcan
                @can('manage app-settings informations-societe')
                    <li class="nav-item">
                        <a class="nav-link @if($activeTab === 'informations-societe') active @endif"
                           href="{{ route('admin.parameters.app-settings.informations-societe.edit') }}">
                            Informations société
                        </a>
                    </li>
                @endcan
                @can('manage app-settings administration-interface')
                    <li class="nav-item">
                        <a class="nav-link @if($activeTab === 'administration-interface') active @endif"
                           href="{{ route('admin.parameters.app-settings.administration-interface.edit') }}">
                            Interface d'administration
                        </a>
                    </li>
                @endcan
                @can('manage app-settings gestion-parc')
                    <li class="nav-item">
                        <a class="nav-link @if($activeTab === 'gestion-parc') active @endif"
                           href="{{ route('admin.parameters.app-settings.gestion-parc.edit') }}">
                            Gestion de parc
                        </a>
                    </li>
                @endcan
            </ul>
        </div><!-- .card-header -->
        <div class="card-body">
            @if ($activeTab === 'coordonnees')
                <form action="{{ route('admin.parameters.app-settings.coordonnees.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.parameters.app-settings.partials.tab.contact-details.coordonnees')
                    <div class="mt-3">
                        <x-btn-save />
                    </div>
                </form>
            @elseif ($activeTab === 'contacts')
                <form action="{{ route('admin.parameters.app-settings.contacts.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.parameters.app-settings.partials.tab.contact-details.contacts')
                    <div class="mt-3">
                        <x-btn-save />
                    </div>
                </form>
            @elseif ($activeTab === 'informations-societe')
                <form action="{{ route('admin.parameters.app-settings.informations-societe.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.parameters.app-settings.partials.tab.contact-details.informations-societe')
                    <div class="mt-3">
                        <x-btn-save />
                    </div>
                </form>
            @elseif ($activeTab === 'administration-interface')
                <form action="{{ route('admin.parameters.app-settings.administration-interface.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.parameters.app-settings.partials.tab.administration-interface')
                    <div class="mt-3">
                        <x-btn-save />
                    </div>
                </form>
            @elseif ($activeTab === 'gestion-parc')
                <form action="{{ route('admin.parameters.app-settings.gestion-parc.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.parameters.app-settings.partials.tab.gestion-parc')
                    <div class="mt-3">
                        <x-btn-save />
                    </div>
                </form>
            @endif
        </div><!-- .card-body -->
    </div><!-- .card -->
@endsection

@if ($activeTab === 'coordonnees')
    @push('onload')
        // Charger la carte Leaflet pour l'onglet Coordonnées
        loadMap();
    @endpush
@endif
