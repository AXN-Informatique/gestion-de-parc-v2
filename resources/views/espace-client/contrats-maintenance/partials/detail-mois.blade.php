{{--
    Détail des interventions décomptées du contrat sur le mois sélectionné
    (legacy : bloc « Détail mois MM/AAAA » de `tache_lst.php`, chargé en AJAX au
    clic sur une ligne de la synthèse).

    Mêmes colonnes que le legacy — n°, date, demande, lieu, durée —, chaque ligne
    renvoyant vers la fiche de la demande d'intervention correspondante (legacy
    `clt_tache.php?id_demande_tache=…`, repris au Lot 1). Le lien est posé sur le
    titre plutôt que sur la ligne entière : le portail n'a pas de JavaScript
    applicatif.

    L'export PDF du suivi que le legacy proposait ici (`contrat_maintenance_pdf.php`)
    n'est pas repris — il n'existe pas davantage côté back-office.

    Variables attendues : `$moisSelectionne`, `$interventionsDuMois`.
--}}
<div class="card mt-4">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-calendar-days"></i>
            Détail du mois {{ $moisSelectionne->format('m/Y') }}
        </h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">N°</th>
                        <th scope="col">Date</th>
                        <th scope="col">Demande</th>
                        <th scope="col">Lieu</th>
                        <th scope="col">Durée</th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($interventionsDuMois as $intervention)
                        <tr>
                            <td class="text-nowrap">
                                {{ $intervention->demandeIntervention?->numero_ticket_client ?: '—' }}
                                @if ($intervention->numero_sequence)
                                    - {{ $intervention->numero_sequence }}
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $intervention->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                            <td>
                                @if ($intervention->demandeIntervention)
                                    <a href="{!! route('espace-client.demandes-interventions.edit', $intervention->demandeIntervention) !!}">
                                        {{ $intervention->demandeIntervention->titre ?: 'Sans titre' }}
                                    </a>
                                @else
                                    <span class="text-body-secondary">—</span>
                                @endif
                            </td>
                            <td>{{ $intervention->site?->nom ?: '—' }}</td>
                            <td class="text-nowrap">{{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary">
                                Aucune intervention décomptée de ce contrat sur ce mois.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</div><!-- .card -->
