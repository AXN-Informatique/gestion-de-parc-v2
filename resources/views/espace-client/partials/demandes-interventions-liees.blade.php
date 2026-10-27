{{--
    Demandes d'intervention portant sur un élément du parc (relation
    polymorphique `elementable`), affichées en lecture seule sur les fiches poste
    et imprimante du portail — legacy `clt_poste_frm.php` / `clt_imprimante.php`,
    blocs « Demandes d'intervention en cours » et « Interventions réalisées ».

    Le legacy séparait ces deux blocs ; ils sont réunis ici en une seule liste
    ordonnée par date décroissante, la colonne « État » portant déjà
    l'information. Reproduire la coupure supposerait de figer une liste d'états
    terminaux, alors que la famille `etat_tache` est un référentiel librement
    éditable (même raisonnement qu'au Lot 1 pour le filtre « en cours »).

    Variables attendues : `$demandesInterventions`.
--}}
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-list-check"></i> Demandes d’intervention
            <span class="badge text-bg-secondary">{{ $demandesInterventions->count() }}</span>
        </h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">N°</th>
                        <th scope="col">Titre / n° d’affaire</th>
                        <th scope="col">Demandée le</th>
                        <th scope="col">État</th>
                        <th scope="col">Comptes-rendus</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($demandesInterventions as $demande)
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
                                @if ($demande->etat)
                                    <span class="badge text-bg-secondary">{{ $demande->etat->libelle }}</span>
                                @else
                                    <span class="text-body-secondary">—</span>
                                @endif
                            </td>
                            <td>{{ $demande->interventions_count }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <x-btn-show
                                        :url="route('espace-client.demandes-interventions.edit', $demande)"
                                        title="Ouvrir cette demande" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">
                                Aucune demande d’intervention sur cet élément.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</div><!-- .card -->
