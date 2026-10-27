<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="raison_sociale">Client</th>
                <th scope="col" data-sortable-column="telephone">Téléphone</th>
                <th scope="col" data-sortable-column="identifiant_connexion">Identifiant</th>
                <th scope="col">Statut contrat</th>
                <th scope="col" data-sortable-column="date_creation">Créé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <div class="d-flex flex-column gap-1">
                        <input type="text" name="s[raison_sociale]" value="{{ $search['raison_sociale'] ?? '' }}"
                            placeholder="Raison sociale"
                            class="form-control form-control-sm search-input" />
                        <input type="text" name="s[ville]" value="{{ $search['ville'] ?? '' }}"
                            placeholder="Ville"
                            class="form-control form-control-sm search-input" />
                    </div>
                </td>
                <td></td>
                <td>
                    <input type="text" name="s[identifiant_connexion]" value="{{ $search['identifiant_connexion'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td colspan="3"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($clients as $client)
                <tr>
                    <td>
                        <a href="{!! route('admin.clients.edit', $client) !!}"
                            class="table-title listing-card__name"
                            title="{{ $client->raison_sociale }}">
                            {!! highlight_search($client->raison_sociale, $search, 'raison_sociale') !!}
                        </a>
                        @if ($client->ville)
                            <div class="listing-card__name small text-body-secondary">
                                {{ $client->code_postal }}
                                {!! highlight_search($client->ville, $search, 'ville') !!}
                            </div>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $client->telephone }}</td>
                    <td class="text-nowrap">{!! highlight_search($client->identifiant_connexion, $search, 'identifiant_connexion') !!}</td>
                    <td class="text-nowrap">
                        @if ($client->a_contrat_proche_echeance)
                            <span class="status-dot status-dot--warning">Échéance proche</span>
                        @elseif ($client->contrats_actifs_count > 0)
                            <span class="status-dot status-dot--success">{{ $client->contrats_actifs_count }} actif(s)</span>
                        @else
                            <span class="status-dot">Aucun contrat</span>
                        @endif
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $client->date_creation?->format('d/m/Y') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.edit', $client)"
                                :title="'Modifier '.e($client->raison_sociale)" />
                            <x-btn-archive
                                :url="route('admin.clients.archive', $client)"
                                :form-id="'client-'.$client->id"
                                :title="'Archiver '.e($client->raison_sociale)"
                                :confirm="'Archiver le client « '.e($client->raison_sociale).' » ? Il ne sera plus proposé à la saisie et perdra l’accès à l’extranet.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucun client.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
