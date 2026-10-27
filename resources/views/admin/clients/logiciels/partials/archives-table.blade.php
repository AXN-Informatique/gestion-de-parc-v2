<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="logiciel_nom">Logiciel</th>
                <th scope="col" data-sortable-column="numero_serie">Clé produit</th>
                <th scope="col">Type de licence</th>
                <th scope="col">Utilisation</th>
                <th scope="col" data-sortable-column="deleted_at">Archivée le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[logiciel_nom]" value="{{ $search['logiciel_nom'] ?? '' }}"
                        placeholder="Nom du logiciel"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <input type="text" name="s[numero_serie]" value="{{ $search['numero_serie'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[type_licence_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($typesLicence as $typeId => $typeLibelle)
                            <option value="{{ $typeId }}" @selected(($search['type_licence_id'] ?? '') == $typeId)>
                                {{ $typeLibelle }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td colspan="3"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @php $logicielPrecedent = null; @endphp
            @forelse ($clientsLogiciels as $clientLogiciel)
                @if ($clientLogiciel->logiciel_nom !== $logicielPrecedent)
                    <tr class="table-light">
                        <th scope="colgroup" colspan="6" class="small text-body-secondary text-uppercase">
                            {{ $clientLogiciel->logiciel_nom }}
                        </th>
                    </tr>
                    @php $logicielPrecedent = $clientLogiciel->logiciel_nom; @endphp
                @endif
                <tr class="text-body-secondary">
                    <td>
                        <span class="fw-semibold listing-card__name" title="{{ $clientLogiciel->logiciel?->nom }}">{!! highlight_search($clientLogiciel->logiciel?->nom, $search, 'logiciel_nom') !!}</span>
                        <div class="small">{{ $clientLogiciel->logiciel?->editeur?->libelle ?: '—' }}</div>
                    </td>
                    <td>
                        @if (! $clientLogiciel->numero_serie)
                            <span class="fst-italic">— non renseignée</span>
                        @elseif (auth()->user()?->can('view license keys'))
                            {!! highlight_search($clientLogiciel->numero_serie, $search, 'numero_serie') !!}
                        @else
                            <span class="font-monospace" title="Clé masquée — permission « voir les clés de licence » requise">
                                •••• {{ mb_substr($clientLogiciel->numero_serie, -4) }}
                            </span>
                        @endif
                    </td>
                    <td>
                        @if ($clientLogiciel->typeLicence?->libelle)
                            <span class="badge text-bg-light">{{ $clientLogiciel->typeLicence->libelle }}</span>
                        @else
                            <span class="fst-italic">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="font-monospace">{{ $clientLogiciel->postes_count }} / {{ $clientLogiciel->nombre_licences ?? '—' }}</span>
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $clientLogiciel->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.logiciels.restore', [$client, $clientLogiciel])"
                                :form-id="'client-logiciel-'.$clientLogiciel->id"
                                :title="'Restaurer '.e($clientLogiciel->logiciel?->nom)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucune licence archivée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
