@extends('sb-admin::layout-auth', [
    $withBackLink = false,
])

@push('head')
    @include('layouts.partials.favicon')
@endpush


{{-- ===== EXEMPLE =============================================================
    Ajouter des styles liés à des librairies "externes"
----------> A supprimer si non utilisé <----------------------------------- --}}

{{--
@push('styles')
    @stack('blade-ui-kit-bs-styles')
    @livewireStyles
@endpush
--}}


{{-- ===== EXEMPLE =============================================================
    Ajouter un contenu **avant** les "card d'authentication"
----------> A supprimer si non utilisé <----------------------------------- --}}

@section('content-before-card')
    <div class="d-flex justify-content-center mb-3">
        {{-- <p class="h3 mb-4 text-center">{{ config('app.name') }}</p> --}}
        <img class="logo" src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}">
    </div>
@endsection


{{-- ===== EXEMPLE =============================================================
    Ajouter un contenu **après** les "card d'authentication"
----------> A supprimer si non utilisé <----------------------------------- --}}

{{--
@section('content-after-card')
    <p class="mt-4 text-center">Est-ce qu’un éléphant s’est trompé ?</p>
@endsection
--}}


{{-- ===== EXEMPLE =============================================================
    Ajouter un contenu HTML en bas du body (souvent "hors" affichage)
----------> A supprimer si non utilisé <----------------------------------- --}}

{{--
@push('extra-html')
    @stack('blade-ui-kit-bs-html')
@endpush
--}}


{{-- ===== EXEMPLE =============================================================
    Ajouter des scripts liés à des librairies "externes"
----------> A supprimer si non utilisé <----------------------------------- --}}

{{--
@push('scripts')
    @routes
    <script src="{!! mix('assets/js/admin/fa-admin.js') !!}"></script>
    @stack('blade-ui-kit-bs-scripts')
    @livewireScripts
@endpush
--}}
