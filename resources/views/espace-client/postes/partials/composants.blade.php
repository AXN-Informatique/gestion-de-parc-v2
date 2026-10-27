{{--
    Composants rattachés au poste, **en lecture seule** : utilisateurs, écrans,
    cartes réseau, périphériques, imprimantes, licences logicielles et
    configurations réseau (legacy `clt_poste_frm.php`, qui ouvrait une popup par
    type de composant — icônes réservées aux intervenants AXN).

    Aucun formulaire d'association ou de dissociation ici : il n'existe aucune
    route d'écriture sur ces pivots côté portail.

    Les composants archivés depuis leur rattachement restent affichés (RT-4d) :
    le parc réel du poste ne change pas parce qu'une imprimante ou une licence a
    été archivée côté référentiel.

    Variables attendues : `$poste`, `$protocoles`.
--}}
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0"><i class="fa-light fa-puzzle-piece"></i> Composants rattachés</h2>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6">
                <h3 class="h6"><i class="fa-light fa-user"></i> Utilisateurs</h3>
                <ul class="list-unstyled mb-0">
                    @forelse ($poste->utilisateurs as $utilisateur)
                        <li>
                            {{ $utilisateur->nomComplet() }}
                            @if ($utilisateur->service)
                                <span class="text-body-secondary">— {{ $utilisateur->service->nom }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="text-body-secondary">Aucun utilisateur rattaché.</li>
                    @endforelse
                </ul>
            </div><!-- .col-* -->

            <div class="col-md-6">
                <h3 class="h6"><i class="fa-light fa-display"></i> Écrans</h3>
                <ul class="list-unstyled mb-0">
                    @forelse ($poste->ecrans as $ecran)
                        <li>{{ $ecran->libelleComplet() }}</li>
                    @empty
                        <li class="text-body-secondary">Aucun écran rattaché.</li>
                    @endforelse
                </ul>
            </div><!-- .col-* -->

            <div class="col-md-6">
                <h3 class="h6"><i class="fa-light fa-ethernet"></i> Cartes réseau</h3>
                <ul class="list-unstyled mb-0">
                    @forelse ($poste->cartes as $carte)
                        <li>{{ $carte->libelleComplet() }}</li>
                    @empty
                        <li class="text-body-secondary">Aucune carte rattachée.</li>
                    @endforelse
                </ul>
            </div><!-- .col-* -->

            <div class="col-md-6">
                <h3 class="h6"><i class="fa-light fa-keyboard"></i> Périphériques</h3>
                <ul class="list-unstyled mb-0">
                    @forelse ($poste->peripheriques as $peripherique)
                        <li>{{ $peripherique->libelleComplet() }}</li>
                    @empty
                        <li class="text-body-secondary">Aucun périphérique rattaché.</li>
                    @endforelse
                </ul>
            </div><!-- .col-* -->

            <div class="col-md-6">
                <h3 class="h6"><i class="fa-light fa-print"></i> Imprimantes</h3>
                <ul class="list-unstyled mb-0">
                    @forelse ($poste->imprimantes as $imprimante)
                        <li>
                            {{-- Une imprimante archivée reste affichée (RT-4d) mais
                                 n'est plus cliquable : sa fiche n'est plus servie
                                 (le binding du portail n'inclut pas la corbeille). --}}
                            @if ($imprimante->trashed())
                                {{ $imprimante->nom ?: 'Imprimante #'.$imprimante->id }}
                                <span class="badge text-bg-light text-body-secondary">archivée</span>
                            @else
                                <a href="{!! route('espace-client.imprimantes.show', $imprimante) !!}">
                                    {{ $imprimante->nom ?: 'Imprimante #'.$imprimante->id }}
                                </a>
                            @endif
                            @if ($imprimante->pivot->est_locale)
                                <span class="badge text-bg-secondary">locale</span>
                            @endif
                        </li>
                    @empty
                        <li class="text-body-secondary">Aucune imprimante rattachée.</li>
                    @endforelse
                </ul>
            </div><!-- .col-* -->

            <div class="col-md-6">
                <h3 class="h6"><i class="fa-light fa-compact-disc"></i> Logiciels installés</h3>
                <ul class="list-unstyled mb-0">
                    @forelse ($poste->logiciels as $clientLogiciel)
                        <li>
                            {{ $clientLogiciel->logiciel?->nom ?: 'Licence #'.$clientLogiciel->id }}
                            @if ($clientLogiciel->numero_serie)
                                <span class="text-body-secondary">— {{ $clientLogiciel->numero_serie }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="text-body-secondary">Aucun logiciel installé.</li>
                    @endforelse
                </ul>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <h3 class="h6 mt-4"><i class="fa-light fa-network-wired"></i> Configurations réseau</h3>
        <div class="table-responsive">
            <table class="table table-sm bg-white border mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">Protocole</th>
                        <th scope="col">Adresse IP</th>
                        <th scope="col">Nom d’ordinateur</th>
                        <th scope="col">Domaine</th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($protocoles as $protocole)
                        <tr>
                            <td>{{ $protocole->protocole?->libelle ?: '—' }}</td>
                            <td>
                                @if ($protocole->dhcp)
                                    <span class="badge text-bg-info">DHCP</span>
                                @else
                                    {{ $protocole->adresse_ip ?: '—' }}
                                @endif
                            </td>
                            <td>{{ $protocole->nom_ordinateur ?: '—' }}</td>
                            <td>{{ $protocole->domaine ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-body-secondary">
                                Aucune configuration réseau pour ce poste.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</div><!-- .card -->
