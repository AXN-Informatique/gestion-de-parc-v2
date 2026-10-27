<!doctype html>
<html lang="{{ app()->getLocale() }}">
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
    <body class="d-flex align-items-center {{ $bodyClass ?? '' }}" data-app-env="{{ app_env_name() }}">
        <main class="container-fluid">
            <div class="mx-auto" style="width: 22rem">
                @yield('content-before-card')
                {{-- Surcharge projet : pas de card-primary (en-tête bleu non lisible, !important du package) ni de shadow-none (ombre Horizon supprimée) --}}
                <div class="card auth-card">
                    <div class="card-header justify-content-center">
                        @if (! empty($titlePage) || ! empty($title))
                            <h1 class="h4 my-2 fw-light text-uppercase">
                                {!! !empty($titlePage) ? $titlePage : $title !!}
                            </h1>
                        @endif
                    </div>
                    <div class="card-body">
                        @unless (empty($message))
                            <div class="lead mb-4">
                                {!! $message !!}
                            </div>
                        @endunless
                        @yield('content')
                    </div>
                    @if ($withBackLink ??= true)
                        <div class="card-footer text-center position-relative">
                            <a href="{{ route('home') }}" class="text-uppercase text-decoration-none stretched-link">
                                {{ trans('back.home') }}
                            </a>
                        </div>
                    @endif
                </div>
                @yield('content-after-card')
            </div>
        </main>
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
