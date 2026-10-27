{{--
    Tableau des demandes d'intervention du client connecté.

    Mêmes colonnes que l'écran AXN, au temps total près : celui-ci agrège les
    temps saisis par les intervenants AXN, information de production interne que
    le legacy n'exposait pas au client dans sa liste.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">N°</th>
                <th scope="col">Titre / n° d’affaire</th>
                <th scope="col">Demandée le</th>
                <th scope="col">Matériel concerné</th>
                <th scope="col">État</th>
                <th scope="col">Validation</th>
                <th scope="col">Comptes-rendus</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($demandes as $demande)
                <tr>
                    <td>{{ $demande->numero_ticket_client ?: '—' }}</td>
                    <td>
                        <a href="{!! route('espace-client.demandes-interventions.edit', $demande) !!}">
                            {!! $demande->titre ? highlight_search($demande->titre, $search, 'titre') : '<em>Sans titre</em>' !!}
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
                    <td>
                        {{-- Trois états, comme le legacy `validation_adm_client` :
                             non lue (NULL), validée (true), refusée (false). --}}
                        @if (!$client->est_complexe)
                            <span class="text-body-secondary">—</span>
                        @elseif ($demande->validee_par_administrateur === true)
                            <span class="badge text-bg-success">Validée</span>
                        @elseif ($demande->validee_par_administrateur === false)
                            <span class="badge text-bg-danger">Refusée</span>
                        @else
                            <span class="badge text-bg-warning">Non lue</span>
                        @endif
                    </td>
                    <td>{{ $demande->interventions_count }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('espace-client.demandes-interventions.edit', $demande)"
                                title="Ouvrir cette demande" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-body-secondary">Aucune demande d’intervention.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
