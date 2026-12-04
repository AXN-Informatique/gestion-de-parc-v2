<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="logiciel_nom">Logiciel</th>
                <th scope="col" data-sortable-column="numero_serie">Clé produit</th>
                <th scope="col">Type de licence</th>
                <th scope="col">Utilisation</th>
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
                    <select name="s[type_licence_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($typesLicence as $typeId => $typeLibelle)
                            <option value="{{ $typeId }}" @selected(($search['type_licence_id'] ?? '') == $typeId)>
                                {{ $typeLibelle }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td></td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @php $logicielPrecedent = null; @endphp
            @forelse ($clientsLogiciels as $clientLogiciel)
                @if ($clientLogiciel->logiciel_nom !== $logicielPrecedent)
                    <tr class="table-light">
                        <th scope="colgroup" colspan="5" class="small text-body-secondary" title="{{ $clientLogiciel->logiciel?->nom }}">
                            <span class="d-inline text-uppercase listing-card__name">{!! highlight_search($clientLogiciel->logiciel?->nom, $search, 'logiciel_nom') !!}</span>
                            @if ($clientLogiciel->logiciel?->editeur?->libelle)
                                <span class="d-inline fst-italic fw-normal">{{ $clientLogiciel->logiciel->editeur->libelle }}</span>
                            @endif
                        </th>
                    </tr>
                    @php $logicielPrecedent = $clientLogiciel->logiciel_nom; @endphp
                @endif
                <tr>
                    {{-- Logiciel et éditeur portés par l'en-tête de groupe. --}}
                    <td></td>
                    <td>
                        @if (! $clientLogiciel->numero_serie)
                            {{-- Clé non renseignée : cellule vide. --}}
                        @elseif (auth()->user()?->can('view license keys'))
                            {!! highlight_search($clientLogiciel->numero_serie, $search, 'numero_serie') !!}
                            <x-btn-copy :string="$clientLogiciel->numero_serie" hide-text sm title="Copier la clé complète" />
                        @else
                            {{-- Pas de bouton copier ici : la valeur complète ne doit jamais
                                atteindre le HTML (même masquée à l'écran, un data-attribute
                                de copie resterait lisible depuis l'inspecteur du navigateur). --}}
                            <span class="font-monospace text-body-secondary" title="Clé masquée — permission « voir les clés de licence » requise">
                                •••• {{ mb_substr($clientLogiciel->numero_serie, -4) }}
                            </span>
                        @endif
                    </td>
                    <td>
                        @if ($clientLogiciel->typeLicence?->libelle)
                            <span class="badge text-bg-light text-body-secondary">{{ $clientLogiciel->typeLicence->libelle }}</span>
                        @else
                            <span class="fst-italic text-body-secondary">—</span>
                        @endif
                    </td>
                    <td>
                        @php $conformite = $clientLogiciel->conformite(); @endphp
                        <span class="font-monospace">{{ $clientLogiciel->postes_count }} / {{ $clientLogiciel->nombre_licences ?? '—' }}</span>
                        @if ($conformite === 'depassement')
                            <span class="status-dot status-dot--danger ms-2">dépassement</span>
                        @elseif ($conformite === 'jamais_installee')
                            <span class="status-dot status-dot--warning ms-2">jamais installée</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                :title="'Modifier '.e($clientLogiciel->logiciel?->nom)"
                                data-bs-toggle="modal"
                                data-bs-target="#clients-logiciels-modal-edit-{{ $clientLogiciel->id }}" />
                            <x-btn-archive
                                :url="route('admin.clients.logiciels.archive', [$client, $clientLogiciel])"
                                :form-id="'client-logiciel-'.$clientLogiciel->id"
                                :title="'Archiver '.e($clientLogiciel->logiciel?->nom)"
                                :confirm="'Archiver la licence « '.e($clientLogiciel->logiciel?->nom).' » ? Elle ne sera plus proposée à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucune licence.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
