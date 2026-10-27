{{--
    Layout du portail client (garde `client`), utilisé par tous les écrans
    servis une fois le client connecté.

    Pourquoi un layout dédié plutôt que `layouts.admin` :

     - `layouts.admin` est le gabarit **back-office** (`sb-admin::layout`) : il
       affiche le menu AXN, construit à partir de l'utilisateur du garde `web` —
       vide sur le portail.

    Ce layout est volontairement minimal et **sans JavaScript applicatif** : ni
    jQuery ni Select2 (convention n°3 du plan de migration), mais aussi ni
    Bootstrap JS ni SweetAlert2. Les écrans du portail se passent de composants
    interactifs : les zones dépliantes utilisent l'élément natif `<details>`, les
    confirmations de suppression le `confirm()` du navigateur, et les messages
    flash sont rendus en alertes Bootstrap statiques (cf. `x-notify` ci-dessous)
    plutôt qu'en toasts SweetAlert2 — seule variante du notifier qui ne réclame
    aucun script. Le seul fichier chargé est FontAwesome, pour les icônes.

    La feuille de styles est `assets/css/espace-client/app.css` : la chaîne SASS
    d'origine du back-office (Bootstrap 5 + SB Admin), conservée à l'identique
    quand le back-office est passé au thème Horizon (rail de navigation, bandeau
    KPI). Le portail garde ainsi son apparence sans suivre les refontes du
    back-office ; les deux entrées partagent les mêmes partiels SASS.

    Variables attendues (toutes optionnelles sauf `title`) :
     - `title` : titre de l'onglet ;
     - `titlePage` / `titlePageComplement` : titre et sous-titre de la page,
       mêmes noms que côté `layouts.admin` pour ne pas dérouter à la lecture.

    Sections :
     - `content` : le corps de la page ;
     - `context-zone` : barre d'actions affichée à droite du titre.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{!! (!empty($title) ? $title . ' - ' : '') . config('app.name') !!}</title>

    @include('layouts.partials.favicon')

    <link href="{{ mix('assets/css/espace-client/app.css') }}" rel="stylesheet">

    @stack('blade-ui-kit-bs-styles')
    @stack('styles')
</head>

<body class="bg-body-tertiary d-flex flex-column min-vh-100">
    @php
        /** @var \App\Models\Client|null $clientConnecte */
        $clientConnecte = Auth::guard('client')->user();
    @endphp

    <header>
        <nav class="navbar navbar-expand bg-dark border-bottom" data-bs-theme="dark">
            <div class="container-fluid">
                <a class="navbar-brand" href="{{ route('espace-client.dashboard') }}">
                    <i class="fa-light fa-screwdriver-wrench"></i> Espace client
                </a>

                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('espace-client.dashboard') }}">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('espace-client.demandes-interventions.list') }}">
                            Demandes d’intervention
                        </a>
                    </li>
                    {{-- Consultation du parc : l'entrée disparaît pour le seul
                         profil que le legacy en écartait — l'utilisateur simple
                         d'un client « complexe » (cf. PostePolicy /
                         ImprimantePolicy, via App\Policies\Concerns\AccesPortailClient).
                         Les policies sont interrogées sur le garde `client`,
                         `Gate::allows()` résolvant sinon l'utilisateur du garde
                         par défaut (`web`), vide ici. --}}
                    @if ($clientConnecte && Gate::forUser($clientConnecte)->allows('viewAny', \App\Models\Poste::class))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('espace-client.postes.list') }}">Postes</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('espace-client.imprimantes.list') }}">Imprimantes</a>
                        </li>
                        {{-- Lot 3 : mêmes conditions d'accès, portées par les
                             mêmes policies (ElementReseauPolicy /
                             ElementTelecomPolicy réutilisent AccesPortailClient).
                             Une seule condition suffit donc pour les quatre
                             entrées. --}}
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('espace-client.elements-reseau.list') }}">
                                Éléments réseau
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('espace-client.elements-telecom.list') }}">
                                Éléments télécom
                            </a>
                        </li>
                        {{-- Lot 5 : `$permissions['tache_lst'] = 3` côté legacy,
                             exactement comme les écrans de parc —
                             ContratMaintenancePolicy réutilise le même trait
                             AccesPortailClient, la condition ci-dessus vaut donc
                             aussi pour cette entrée. --}}
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('espace-client.contrats-maintenance.list') }}">
                                Contrats de maintenance
                            </a>
                        </li>
                    @endif
                    {{-- Lot 4 : condition distincte, et volontairement pas celle
                         ci-dessus. `procedure.php` est le seul écran du portail
                         déclaré au niveau 4 dans le legacy : il reste ouvert à
                         l'utilisateur simple d'un client « complexe », que les
                         écrans de parc écartent. ProcedurePolicy::viewAny()
                         répond donc `true` à tout client — la gate est conservée
                         pour rester homogène avec les autres entrées, pas parce
                         qu'elle filtre. --}}
                    @if ($clientConnecte && Gate::forUser($clientConnecte)->allows('viewAny', \App\Models\Procedure::class))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('espace-client.procedures.list') }}">Procédures</a>
                        </li>
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-3">
                    @if ($clientConnecte)
                        <span class="navbar-text text-truncate" style="max-width: 24rem;">
                            {{ $clientConnecte->raison_sociale }}
                            @if (session('espace_client.est_administrateur') === true)
                                <span class="badge text-bg-secondary">Administrateur</span>
                            @endif
                        </span>
                    @endif

                    {{-- Déconnexion en POST : la route l'exige (invalidation de
                         session + régénération du jeton). --}}
                    <form action="{{ route('espace-client.logout') }}" method="post" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-light">
                            <i class="fa-light fa-right-from-bracket"></i> Déconnexion
                        </button>
                    </form>
                </div>
            </div><!-- .container-fluid -->
        </nav>
    </header>

    <main class="container-fluid py-4 flex-grow-1" id="contenu-principal">
        @if (!empty($titlePage) || View::hasSection('context-zone'))
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    @if (!empty($titlePage))
                        <h1 class="h3 mb-0">{{ $titlePage }}</h1>
                        @if (!empty($titlePageComplement))
                            <p class="text-body-secondary mb-0">{!! $titlePageComplement !!}</p>
                        @endif
                    @endif
                </div>
                <div>
                    @yield('context-zone')
                </div>
            </div>
        @endif

        {{-- Messages flash posés par les contrôleurs (`notify()->success(...)`).
             La vue par défaut du notifier est `notifier::sweetalert2`, qui a
             besoin de `window.Swal` : on lui substitue ici la variante alerte
             Bootstrap 5, purement HTML. --}}
        <x-notify view-name="notifier::bootstrap-5-alert" />

        @yield('content')
    </main>

    <footer class="border-top bg-white py-3">
        <div class="container-fluid text-body-secondary small">
            {{ config('app.name') }} — espace client
        </div>
    </footer>

    @stack('blade-ui-kit-bs-html')

    {{-- FontAwesome (icônes `fa-light`), seul script chargé par ce layout. --}}
    <script src="{{ mix('assets/js/admin/fa-admin.js') }}"></script>

    @stack('scripts')
</body>

</html>
