<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="client_raison_sociale">Client</th>
                <th scope="col" data-sortable-column="numero_contrat">N° de contrat</th>
                <th scope="col" data-sortable-column="intitule">Intitulé</th>
                <th scope="col">Type</th>
                <th scope="col" data-sortable-column="date_debut">Début</th>
                <th scope="col" data-sortable-column="date_fin">Fin</th>
                <th scope="col">Forfait mensuel</th>
                <th scope="col">État</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[client]" value="{{ $search['client'] ?? '' }}"
                        class="form-control form-control-sm search-input" placeholder="Client" />
                </td>
                <td>
                    <input type="text" name="s[numero_contrat]" value="{{ $search['numero_contrat'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <input type="text" name="s[intitule]" value="{{ $search['intitule'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[type_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($types as $typeId => $typeLibelle)
                            <option value="{{ $typeId }}" @selected(($search['type_id'] ?? '') == $typeId)>{{ $typeLibelle }}</option>
                        @endforeach
                    </select>
                </td>
                <td></td>
                <td></td>
                <td></td>
                <td>
                    <select name="s[etat_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($etats as $etatId => $etatLibelle)
                            <option value="{{ $etatId }}" @selected(($search['etat_id'] ?? '') == $etatId)>{{ $etatLibelle }}</option>
                        @endforeach
                    </select>
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($contratsMaintenance as $contratMaintenance)
                <tr>
                    <td>
                        @if ($contratMaintenance->client)
                            <a href="{{ route('admin.clients.edit', $contratMaintenance->client_id) }}">
                                {!! highlight_search($contratMaintenance->client->raison_sociale, $search, 'client') !!}
                            </a>
                            @if ($contratMaintenance->client->trashed())
                                <span class="badge text-bg-light">Archivé</span>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.clients.contrats-maintenance.edit', [$contratMaintenance->client_id, $contratMaintenance]) }}" class="table-title listing-card__name" title="{{ $contratMaintenance->numero_contrat }}">
                            {!! highlight_search($contratMaintenance->numero_contrat, $search, 'numero_contrat') !!}
                        </a>
                    </td>
                    <td>{!! highlight_search($contratMaintenance->intitule, $search, 'intitule') !!}</td>
                    <td>{{ $contratMaintenance->type?->libelle }}</td>
                    <td class="text-nowrap listing-card__date">{{ $contratMaintenance->date_debut?->format('d/m/Y') }}</td>
                    <td class="text-nowrap listing-card__date">{{ $contratMaintenance->date_fin?->format('d/m/Y') }}</td>
                    <td class="text-nowrap">{{ duree_heures_minutes($contratMaintenance->duree_forfait_minutes) }}</td>
                    <td class="text-nowrap"><span class="status-dot">{{ $contratMaintenance->etat?->libelle }}</span></td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.contrats-maintenance.edit', [$contratMaintenance->client_id, $contratMaintenance])"
                                :title="'Modifier le contrat '.e($contratMaintenance->numero_contrat)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-body-secondary">Aucun contrat de maintenance.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
