<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="raison_sociale">Client</th>
                <th scope="col" data-sortable-column="telephone">Téléphone</th>
                <th scope="col" data-sortable-column="identifiant_connexion">Identifiant</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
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
                <td colspan="2"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($clients as $client)
                <tr class="text-body-secondary">
                    <td>
                        <span class="fw-semibold clients-list__name" title="{{ $client->raison_sociale }}">
                            {!! highlight_search($client->raison_sociale, $search, 'raison_sociale') !!}
                        </span>
                        @if ($client->ville)
                            <div class="small clients-list__name">
                                {{ $client->code_postal }}
                                {!! highlight_search($client->ville, $search, 'ville') !!}
                            </div>
                        @endif
                    </td>
                    <td>{{ $client->telephone }}</td>
                    <td>{!! highlight_search($client->identifiant_connexion, $search, 'identifiant_connexion') !!}</td>
                    <td class="text-nowrap clients-list__date">{{ $client->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.restore', $client)"
                                :form-id="'client-'.$client->id"
                                :title="'Restaurer '.e($client->raison_sociale)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucun client archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
