@extends('sb-admin::layout')

@push('styles')
    @stack('blade-ui-kit-bs-styles')
    @livewireUploadHandlerStyles
@endpush

@push('head')
    @include('layouts.partials.favicon')
@endpush

@push('extra-html')
    @stack('blade-ui-kit-bs-html')
@endpush

@push('scripts')
    @routes
    <script src="{!! mix('assets/js/admin/fa-admin.js') !!}"></script>
    @stack('blade-ui-kit-bs-scripts')
    @livewireUploadHandlerScripts
@endpush