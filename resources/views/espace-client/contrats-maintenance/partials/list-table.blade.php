{{--
    Tableau des contrats de maintenance du client connecté.

    Volontairement pauvre : numéro, intitulé, période et état. Les champs que le
    legacy réservait au profil AXN (plafonnement en particulier) n'apparaissent ni
    ici ni sur la fiche.

    Variables attendues : `$contratsMaintenance`, `$search`.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">N° de contrat</th>
                <th scope="col">Intitulé</th>
                <th scope="col">Début</th>
                <th scope="col">Fin</th>
                <th scope="col">État</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($contratsMaintenance as $contratMaintenance)
                <tr>
                    <td>
                        <a href="{!! route('espace-client.contrats-maintenance.show', $contratMaintenance) !!}" class="fw-semibold">
                            {!! highlight_search($contratMaintenance->numero_contrat, $search, 'numero_contrat') !!}
                        </a>
                    </td>
                    <td>
                        {!! $contratMaintenance->intitule
                            ? highlight_search($contratMaintenance->intitule, $search, 'intitule')
                            : '<span class="text-body-secondary">—</span>' !!}
                    </td>
                    <td class="text-nowrap">{{ $contratMaintenance->date_debut?->format('d/m/Y') ?: '—' }}</td>
                    <td class="text-nowrap">{{ $contratMaintenance->date_fin?->format('d/m/Y') ?: '—' }}</td>
                    <td>
                        @if ($contratMaintenance->etat)
                            <span class="badge text-bg-secondary">{{ $contratMaintenance->etat->libelle }}</span>
                        @else
                            <span class="text-body-secondary">—</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-show
                                :url="route('espace-client.contrats-maintenance.show', $contratMaintenance)"
                                title="Consulter le suivi de ce contrat" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucun contrat de maintenance.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
