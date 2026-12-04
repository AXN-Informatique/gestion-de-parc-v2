@extends('layouts.admin', [
    'title' => 'Modifier un poste',
    'titlePage' => 'Modifier un poste',
    'titlePageComplement' => e($client->raison_sociale).' — '.e($poste->nom),
])

@section('context-zone-second')
    <div class="btn-group" role="group">
        <x-btn-create
            :url="route('admin.clients.postes.create', $client)"
            title="Ajouter un poste" />
        <a href="{{ route('admin.clients.edit', $client) }}#parc" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div class="fiche-poste">
        <div class="fiche-poste__status">
            @if ($poste->ficheComplete())
                <span class="status-dot status-dot--success">Fiche complète</span>
            @else
                <span class="status-dot status-dot--danger">Fiche non complète</span>
                <span class="fiche-poste__status-hint">
                    Champs principaux, au moins un utilisateur, un logiciel, une configuration réseau{{ $poste->exigeUnEcran() ? ' et un écran' : '' }}.
                </span>
            @endif
        </div>

        <div class="fiche-poste__grid">
            <div class="fiche-poste__main">
                <form action="{{ route('admin.clients.postes.update', [$client, $poste]) }}" method="POST" accept-charset="UTF-8" novalidate>
                    @csrf
                    @method('PUT')
                    @include('admin.clients.postes.partials.form')
                </form>

                {{-- Configurations réseau du poste (legacy clt_poste_protocole_frm.php) --}}
                @include('admin.clients.postes.partials.protocoles')
            </div><!-- .fiche-poste__main -->

            <aside class="fiche-poste__side" aria-label="Composants du poste">
                {{-- Utilisateurs du poste (legacy clt_poste_utilisateur_frm.php) --}}
                @include('admin.clients.postes.partials.association', [
                    'titre' => 'Utilisateurs',
                    'icone' => 'users',
                    'identifiant' => 'utilisateur',
                    'action' => route('admin.clients.postes.utilisateurs.update', [$client, $poste]),
                    'items' => $utilisateursClient->mapWithKeys(
                        fn ($utilisateur) => [$utilisateur->id => $utilisateur->nomComplet()],
                    )->all(),
                    'selectionnes' => $idsUtilisateurs,
                    'messageVide' => 'Aucun utilisateur actif dans l’annuaire de ce client.',
                ])

                {{-- Écrans du poste (legacy clt_poste_ecran_frm.php). Seuls certains types de
                     poste exigent un écran : le bloc n'est proposé que dans ce cas, ou si des
                     écrans sont déjà rattachés. --}}
                @if ($poste->exigeUnEcran() || $idsEcrans !== [])
                    @include('admin.clients.postes.partials.association', [
                        'titre' => 'Écrans',
                        'icone' => 'display',
                        'identifiant' => 'ecran',
                        'action' => route('admin.clients.postes.ecrans.update', [$client, $poste]),
                        'items' => $catalogueEcrans->mapWithKeys(
                            fn ($ecran) => [$ecran->id => $ecran->libelleComplet()],
                        )->all(),
                        'selectionnes' => $idsEcrans,
                        'description' => $poste->exigeUnEcran()
                            ? 'Au moins un écran est exigé par ce type de poste.'
                            : null,
                        'messageVide' => 'Aucun écran au catalogue du référentiel.',
                    ])
                @endif

                {{-- Licences logicielles du client installées sur le poste (legacy
                     clt_poste_logiciel_frm.php). Le catalogue n'est pas un référentiel
                     global : seules les licences de ce client peuvent être installées. --}}
                @include('admin.clients.postes.partials.association', [
                    'titre' => 'Logiciels',
                    'icone' => 'compact-disc',
                    'identifiant' => 'client-logiciel',
                    'action' => route('admin.clients.postes.logiciels.update', [$client, $poste]),
                    'items' => $catalogueClientsLogiciels,
                    'selectionnes' => $idsClientsLogiciels,
                    'description' => 'Au moins un logiciel installé est exigé pour une fiche complète.',
                    'messageVide' => 'Aucune licence logicielle active chez ce client.',
                ])

                {{-- Périphériques du poste (legacy clt_poste_peripherique_frm.php) --}}
                @include('admin.clients.postes.partials.association', [
                    'titre' => 'Périphériques',
                    'icone' => 'keyboard',
                    'identifiant' => 'peripherique',
                    'action' => route('admin.clients.postes.peripheriques.update', [$client, $poste]),
                    'items' => $cataloguePeripheriques->mapWithKeys(
                        fn ($peripherique) => [$peripherique->id => $peripherique->libelleComplet()],
                    )->all(),
                    'selectionnes' => $idsPeripheriques,
                    'messageVide' => 'Aucun périphérique au catalogue du référentiel.',
                ])

                {{-- Cartes réseau du poste (legacy clt_poste_carte_frm.php) --}}
                @include('admin.clients.postes.partials.association', [
                    'titre' => 'Cartes réseau',
                    'icone' => 'ethernet',
                    'identifiant' => 'carte',
                    'action' => route('admin.clients.postes.cartes.update', [$client, $poste]),
                    'items' => $catalogueCartes->mapWithKeys(
                        fn ($carte) => [$carte->id => $carte->libelleComplet()],
                    )->all(),
                    'selectionnes' => $idsCartes,
                    'messageVide' => 'Aucune carte réseau au catalogue du référentiel.',
                ])

                {{-- Imprimantes du client installées sur le poste (legacy
                     clt_poste_imprimante_frm.php), avec l'indicateur « locale ». --}}
                @include('admin.clients.postes.partials.association', [
                    'titre' => 'Imprimantes',
                    'icone' => 'print',
                    'identifiant' => 'imprimante',
                    'action' => route('admin.clients.postes.imprimantes.update', [$client, $poste]),
                    'items' => $imprimantesClient->pluck('nom', 'id')->all(),
                    'selectionnes' => $idsImprimantes,
                    'bascule' => [
                        'name' => 'locale[]',
                        'libelle' => 'Locale',
                        'actifs' => $idsImprimantesLocales,
                    ],
                    'messageVide' => 'Aucune imprimante chez ce client.',
                ])
            </aside><!-- .fiche-poste__side -->
        </div><!-- .fiche-poste__grid -->
    </div><!-- .fiche-poste -->
@endsection
