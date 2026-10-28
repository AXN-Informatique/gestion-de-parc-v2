<!doctype html>
{{-- Surcharge projet de sb-admin::layout : pose le thème de l'utilisateur (data-theme, data-bs-theme) côté serveur, sans flash. Variable $adminTheme fournie par ViewServiceProvider. À comparer avec le layout du package lors d'une montée de version de axn/laravel-sb-admin. --}}
<html lang="{{ app()->getLocale() }}" data-theme="{{ $adminTheme->value }}" data-bs-theme="{{ $adminTheme->colorMode() }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @stack('head')
        <title>{!! (!empty($titleTag) ? $titleTag . ' - ' : (!empty($title) ? $title . ' - ' : '')) . config('app.name') !!}</title>
        <link href="{{ mix('assets/css/admin/app.css') }}" rel="stylesheet">
        @livewireStyles
        @stack('styles')
    </head>
    <body class="sb-nav-fixed {{ $bodyClass ?? '' }}" data-app-env="{{ app_env_name() }}">
        @include('sb-admin::partials.topnav')
        <div id="sb-sidenav">
            @include('sb-admin::partials.sidenav')
            <div id="sb-sidenav_content">
                @include('sb-admin::partials.header')
                @include('sb-admin::partials.main')
                @include('sb-admin::partials.footer')
            </div>
        </div>
        @stack('extra-html')
        <script src="{{ mix('assets/js/admin/app.js') }}"></script>
        @livewireScripts
        @stack('scripts')
        <script>
            documentReady(function() {
                @stack('onload')
            })
        </script>
        <x-notify />
    </body>
</html>
