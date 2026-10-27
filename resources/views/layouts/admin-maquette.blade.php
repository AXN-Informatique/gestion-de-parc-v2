{{-- Layout des maquettes de refonte : même structure que sb-admin::layout, mais
     avec le build SASS du thème à la place de admin/app.css. Variable requise : $theme. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('layouts.partials.favicon')
        <title>{!! (!empty($titleTag) ? $titleTag . ' - ' : (!empty($title) ? $title . ' - ' : '')) . config('app.name') !!}</title>
        <link href="{{ asset('assets/css/admin/themes/' . $theme . '.css') }}?v={{ @filemtime(public_path('assets/css/admin/themes/' . $theme . '.css')) }}" rel="stylesheet">
        @livewireStyles
        @stack('styles')
    </head>
    <body class="sb-nav-fixed theme-{{ $theme }} {{ $bodyClass ?? '' }}" data-app-env="{{ app_env_name() }}">
        @include('sb-admin::partials.topnav')
        <div id="sb-sidenav">
            @include('sb-admin::partials.sidenav')
            <div id="sb-sidenav_content">
                @include('sb-admin::partials.header')
                @include('sb-admin::partials.main')
                @include('sb-admin::partials.footer')
            </div>
        </div>
        @include('admin.maquettes.partials.switcher')
        @stack('extra-html')
        <script src="{{ mix('assets/js/admin/app.js') }}"></script>
        @livewireScripts
        @routes
        <script src="{!! mix('assets/js/admin/fa-admin.js') !!}"></script>
        @stack('scripts')
        <script>
            documentReady(function() {
                @stack('onload')
            })
        </script>
        <x-notify />
    </body>
</html>
