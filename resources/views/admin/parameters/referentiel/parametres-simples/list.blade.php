@extends('layouts.admin', [
    'title' => $parametre->libellePluriel(),
    'titlePage' => $parametre->libellePluriel(),
    'titlePageComplement' => 'Les fiches proposent ces valeurs dans l’ordre ci-dessous',
])

@section('context-zone-first')
    <x-search-helpers::simple-search
        :action="route('admin.parameters.referentiel.parametres-simples.list', $parametre)"
        without-advanced-search />
@endsection

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            title="Ajouter un élément"
            data-bs-toggle="modal"
            data-bs-target="#parametre-simple-modal-create" />
        <x-btn-archives :url="route('admin.parameters.referentiel.parametres-simples.archives', $parametre)">
            <x-slot:end-content>
                <span class="badge text-bg-light">{{ $elementsArchives }}</span>
            </x-slot>
        </x-btn-archives>
    </div>
@endsection

@section('content')
    <div id="parametre-simple-list-content-wrapper">
        <x-clients.listing-card :items="$elements" :action="route('admin.parameters.referentiel.parametres-simples.list', $parametre)">
            @include('admin.parameters.referentiel.parametres-simples.partials.list-table', [
                // Le glisser-déposer renumérote toute la liste : il est désactivé
                // tant qu'une recherche n'en affiche qu'une partie.
                'triable' => $search === '' || $search === [],
            ])
        </x-clients.listing-card>
    </div><!-- #parametre-simple-list-content-wrapper -->

    {{-- Modale de création --}}
    @include('admin.parameters.referentiel.parametres-simples.partials.form-modal', [
        'element' => $element,
        'useOld' => old('_modal') === 'create',
    ])

    {{-- Une modale de modification par élément affiché --}}
    @foreach ($elements as $element)
        @include('admin.parameters.referentiel.parametres-simples.partials.form-modal', [
            'element' => $element,
            'useOld' => old('_modal') === 'edit-'.$element->id,
        ])
    @endforeach
@endsection

@push('onload')
    {{-- Saisie immédiate du libellé à l'ouverture d'une modale. --}}
    document.addEventListener('shown.bs.modal', (event) => {
        if (event.target.id.startsWith('parametre-simple-modal-')) {
            event.target.querySelector('input[name="libelle"]')?.focus();
        }
    });
@endpush

@if (old('_modal'))
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalElement = document.getElementById('parametre-simple-modal-' + @json(old('_modal')));

                if (modalElement) {
                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                }
            });
        </script>
    @endpush
@endif

@include('search-helpers::init-features')
