@extends('sb-admin::layout-error')

@push('head')
    @include('layouts.partials.favicon')
@endpush

@push('scripts')
    <script src="{!! mix('assets/js/admin/fa-admin.js') !!}"></script>
@endpush
