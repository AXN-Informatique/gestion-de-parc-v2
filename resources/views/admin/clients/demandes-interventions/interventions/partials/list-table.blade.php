<div class="table-responsive">
    <table class="table table-hover bg-white border with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="numero_sequence">N°</th>
                <th scope="col" data-sortable-column="date_realisation">Réalisée le</th>
                <th scope="col" data-sortable-column="sujet">Sujet</th>
                <th scope="col">Objet de compte-rendu</th>
                <th scope="col">Compte-rendu</th>
                <th scope="col">Temps total</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td></td>
                <td></td>
                <td>
                    <input type="text" name="s[sujet]" value="{{ $search['sujet'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
                <td>
                    <input type="text" name="s[compte_rendu]" value="{{ $search['compte_rendu'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($interventions as $intervention)
                <tr>
                    <td>{{ $intervention->numero_sequence }}</td>
                    <td class="text-nowrap">{{ $intervention->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                    <td>{{ $intervention->sujet ?: '—' }}</td>
                    <td>{{ $intervention->objetCompteRendu?->libelle ?: '—' }}</td>
                    <td>
                        <a href="{!! route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention]) !!}">
                            {{ Str::limit((string) $intervention->compte_rendu, 80) ?: 'Voir le compte-rendu' }}
                        </a>
                    </td>
                    <td class="text-nowrap">{{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention])"
                                title="Modifier ce compte-rendu" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-body-secondary">
                        Aucun compte-rendu pour cette demande.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
