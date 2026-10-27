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
        <a href="{!! route('admin.clients.edit', $client) !!}" class="btn btn-outline-secondary">
            <i class="fa-light fa-arrow-left"></i> Retour au client
        </a>
    </div>
@endsection

@section('content')
    <div class="mb-3">
        <span class="badge {{ $poste->ficheComplete() ? 'text-bg-success' : 'text-bg-danger' }}">
            {{ $poste->ficheComplete() ? 'Fiche complète' : 'Fiche non complète' }}
        </span>
    </div>

    <form action="{{ route('admin.clients.postes.update', [$client, $poste]) }}" method="POST" accept-charset="UTF-8" novalidate>
        @csrf
        @method('PUT')
        @include('admin.clients.postes.partials.form')
    </form>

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
                ? 'Ce type de poste exige au moins un écran pour que sa fiche soit complète.'
                : null,
            'messageVide' => 'Aucun écran au catalogue du référentiel.',
        ])
    @endif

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

    {{-- Imprimantes du client installées sur le poste (legacy clt_poste_imprimante_frm.php) --}}
    <div class="card card-outline card-primary mt-3">
        <div class="card-header">
            <h2 class="card-title h5 mb-0">
                <i class="fa-light fa-print"></i> Imprimantes
                <span class="badge text-bg-secondary">{{ count($idsImprimantes) }}</span>
            </h2>
        </div>
        <div class="card-body">
            @if ($imprimantesClient->isEmpty())
                <p class="text-body-secondary mb-0">Aucune imprimante chez ce client.</p>
            @else
                <form action="{{ route('admin.clients.postes.imprimantes.update', [$client, $poste]) }}" method="POST" accept-charset="UTF-8" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row">
                        @foreach ($imprimantesClient as $imprimante)
                            <div class="col-md-6 mb-2">
                                <div class="form-check">
                                    <input type="checkbox" name="ids[]" value="{{ $imprimante->id }}"
                                        id="imprimante-{{ $imprimante->id }}" class="form-check-input"
                                        @checked(in_array($imprimante->id, $idsImprimantes)) />
                                    <label for="imprimante-{{ $imprimante->id }}" class="form-check-label">
                                        {{ $imprimante->nom }}
                                    </label>
                                </div>
                                <div class="form-check ms-4">
                                    <input type="checkbox" name="locale[]" value="{{ $imprimante->id }}"
                                        id="imprimante-{{ $imprimante->id }}-locale" class="form-check-input"
                                        @checked(in_array($imprimante->id, $idsImprimantesLocales)) />
                                    <label for="imprimante-{{ $imprimante->id }}-locale" class="form-check-label small text-body-secondary">
                                        Locale
                                    </label>
                                </div>
                            </div><!-- .col-* -->
                        @endforeach
                    </div><!-- .row -->

                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa-light fa-floppy-disk"></i> Enregistrer
                        </button>
                    </div>
                </form>
            @endif
        </div><!-- .card-body -->
    </div><!-- .card -->

    {{-- Configurations réseau du poste (legacy clt_poste_protocole_frm.php) --}}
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
        'description' => 'Au moins un logiciel installé est nécessaire pour que la fiche du poste soit complète.',
        'messageVide' => 'Aucune licence logicielle active chez ce client.',
    ])

    @include('admin.clients.postes.partials.protocoles')
@endsection
