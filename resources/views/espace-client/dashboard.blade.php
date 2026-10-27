@extends('layouts.espace-client', [
    'title' => 'Tableau de bord',
    'titlePage' => 'Bonjour, '.$client->raison_sociale,
    'titlePageComplement' => 'Connecté en tant que '.($estAdministrateur ? 'administrateur client' : 'utilisateur').'.',
])

@section('context-zone')
    <x-btn-create
        :url="route('espace-client.demandes-interventions.create')"
        text="Nouvelle demande d’intervention" />
@endsection

@section('content')
    @if ($avecValidation && $demandesNonLues > 0)
        <div class="alert alert-warning">
            <i class="fa-light fa-circle-exclamation"></i>
            {{ $demandesNonLues }}
            {{ $demandesNonLues > 1 ? 'demandes sont en attente' : 'demande est en attente' }}
            de validation par l’administrateur client.
        </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="card-title h5 mb-0">
                <i class="fa-light fa-list-check"></i> Demandes d’intervention en cours
                <span class="badge text-bg-secondary">{{ $nombreDemandesEnCours }}</span>
            </h2>
            <a href="{!! route('espace-client.demandes-interventions.list') !!}" class="btn btn-sm btn-outline-secondary">
                <i class="fa-light fa-list"></i> Tout voir
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover bg-white border mb-0">
                    <thead>
                        <tr class="text-nowrap">
                            <th scope="col">N°</th>
                            <th scope="col">Titre / n° d’affaire</th>
                            <th scope="col">Demandée le</th>
                            <th scope="col">Matériel concerné</th>
                            <th scope="col">État</th>
                            <th scope="col">Comptes-rendus</th>
                        </tr>
                    </thead>
                    <tbody class="align-middle">
                        @forelse ($demandesEnCours as $demande)
                            <tr>
                                <td>{{ $demande->numero_ticket_client ?: '—' }}</td>
                                <td>
                                    <a href="{!! route('espace-client.demandes-interventions.edit', $demande) !!}">
                                        {{ $demande->titre ?: 'Sans titre' }}
                                    </a>
                                    @if ($demande->numero_affaire)
                                        <div class="text-body-secondary small">Affaire {{ $demande->numero_affaire }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $demande->date_demande?->format('d/m/Y') ?: '—' }}</td>
                                <td>
                                    {{-- Relation polymorphique : Poste/Imprimante portent `nom`,
                                         les éléments réseau/télécom portent `libelle`. --}}
                                    @if ($demande->elementable)
                                        {{ $demande->elementable->nom ?? $demande->elementable->libelle ?? '—' }}
                                    @else
                                        <span class="text-body-secondary">Parc général</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($demande->etat)
                                        <span class="badge text-bg-secondary">{{ $demande->etat->libelle }}</span>
                                    @else
                                        <span class="text-body-secondary">—</span>
                                    @endif
                                </td>
                                <td>{{ $demande->interventions_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-body-secondary">
                                    Aucune demande d’intervention en cours.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div><!-- .table-responsive -->

            @if ($nombreDemandesEnCours > $limiteDemandesEnCours)
                <p class="text-body-secondary small mt-3 mb-0">
                    Seules les {{ $limiteDemandesEnCours }} demandes les plus récentes sont affichées ici.
                </p>
            @endif
        </div><!-- .card-body -->
    </div><!-- .card -->

    {{-- Consultation du parc (Lots 2 et 3). Le bloc suit la même règle d'accès que
         les écrans eux-mêmes : masqué pour le seul profil que le legacy en
         écartait, l'utilisateur simple d'un client « complexe ». Les quatre
         policies concernées partagent AccesPortailClient, une seule condition
         suffit donc. --}}
    @if (Gate::forUser($client)->allows('viewAny', \App\Models\Poste::class))
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <a href="{{ route('espace-client.postes.list') }}"
                    class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <h2 class="card-title h5 mb-1"><i class="fa-light fa-desktop"></i> Mes postes</h2>
                        <p class="text-body-secondary mb-0">Consulter le parc informatique de votre entreprise.</p>
                    </div><!-- .card-body -->
                </a>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <a href="{{ route('espace-client.imprimantes.list') }}"
                    class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <h2 class="card-title h5 mb-1"><i class="fa-light fa-print"></i> Mes imprimantes</h2>
                        <p class="text-body-secondary mb-0">Consulter les imprimantes installées chez vous.</p>
                    </div><!-- .card-body -->
                </a>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <a href="{{ route('espace-client.elements-reseau.list') }}"
                    class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <h2 class="card-title h5 mb-1"><i class="fa-light fa-network-wired"></i> Mes éléments réseau</h2>
                        <p class="text-body-secondary mb-0">Switches, routeurs, bornes et autres équipements réseau.</p>
                    </div><!-- .card-body -->
                </a>
            </div><!-- .col-* -->
            <div class="col-md-6">
                <a href="{{ route('espace-client.elements-telecom.list') }}"
                    class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <h2 class="card-title h5 mb-1"><i class="fa-light fa-phone-office"></i> Mes éléments télécom</h2>
                        <p class="text-body-secondary mb-0">Lignes, standards et abonnements télécom.</p>
                    </div><!-- .card-body -->
                </a>
            </div><!-- .col-* -->
            {{-- Lot 5 : même règle d'accès que les quatre cartes ci-dessus
                 (`$permissions['tache_lst'] = 3`, trait AccesPortailClient
                 partagé), d'où sa place dans ce bloc. --}}
            <div class="col-md-6">
                <a href="{{ route('espace-client.contrats-maintenance.list') }}"
                    class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <h2 class="card-title h5 mb-1"><i class="fa-light fa-file-contract"></i> Mes contrats de maintenance</h2>
                        <p class="text-body-secondary mb-0">Suivre le solde mensuel de vos heures de maintenance.</p>
                    </div><!-- .card-body -->
                </a>
            </div><!-- .col-* -->
        </div><!-- .row -->
    @endif

    {{-- Procédures (Lot 4) : carte à part, et hors du bloc ci-dessus à dessein.
         `procedure.php` est le seul écran du portail déclaré au niveau 4 côté
         legacy, il reste donc ouvert à l'utilisateur simple d'un client
         « complexe » que les écrans de parc écartent — la carte ne peut pas
         partager leur condition. --}}
    @if (Gate::forUser($client)->allows('viewAny', \App\Models\Procedure::class))
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <a href="{{ route('espace-client.procedures.list') }}"
                    class="card h-100 text-decoration-none text-body">
                    <div class="card-body">
                        <h2 class="card-title h5 mb-1"><i class="fa-light fa-file-lines"></i> Mes procédures</h2>
                        <p class="text-body-secondary mb-0">Consulter les documents mis à votre disposition par AXN.</p>
                    </div><!-- .card-body -->
                </a>
            </div><!-- .col-* -->
        </div><!-- .row -->
    @endif

    {{-- Plus d'encart « pas encore disponible » : le suivi de contrat de
         maintenance était le dernier écran self-service du legacy qui manquait
         ici (Lot 5), tous les domaines du portail sont désormais repris. --}}
@endsection
