{{--
    Comptes-rendus d'intervention rattachés à la demande (legacy `clt_tache.php`,
    boucle sur les interventions de la demande), **en lecture seule**.

    Adapté de `admin.clients.demandes-interventions.partials.interventions`, sans
    le bouton « Ajouter un compte-rendu » ni l'action « Modifier » : la saisie
    d'un compte-rendu est réservée aux intervenants AXN (InterventionPolicy
    répond `false` à `create`/`update` pour un client), comme dans le legacy.

    `commentaire_interne` — note interne AXN — n'est affiché nulle part ici.

    Variables attendues : `$demande`, `$interventions`.
--}}
<div class="card mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-screwdriver-wrench"></i> Comptes-rendus d’intervention
            <span class="badge text-bg-secondary">{{ $interventions->count() }}</span>
        </h2>
        @if ($interventions->isNotEmpty())
            <a href="{!! route('espace-client.demandes-interventions.interventions.list', $demande) !!}"
                class="btn btn-sm btn-outline-secondary">
                <i class="fa-light fa-list"></i> Tout voir
            </a>
        @endif
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">N°</th>
                        <th scope="col">Réalisée le</th>
                        <th scope="col">Sujet</th>
                        <th scope="col">Compte-rendu</th>
                        <th scope="col">Temps passé</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($interventions as $intervention)
                        <tr>
                            <td>{{ $intervention->numero_sequence }}</td>
                            <td class="text-nowrap">{{ $intervention->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                            <td>{{ $intervention->sujet ?: '—' }}</td>
                            <td>
                                <a href="{!! route('espace-client.demandes-interventions.interventions.show', [$demande, $intervention]) !!}">
                                    {{ Str::limit((string) $intervention->compte_rendu, 80) ?: 'Voir le compte-rendu' }}
                                </a>
                            </td>
                            {{-- Temps passé : même information que la fiche
                                 d'intervention déjà transmise au client. --}}
                            <td class="text-nowrap">{{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <x-btn-show
                                        :url="route('espace-client.demandes-interventions.interventions.show', [$demande, $intervention])"
                                        title="Consulter ce compte-rendu" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">
                                Aucun compte-rendu pour cette demande.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</div><!-- .card -->
