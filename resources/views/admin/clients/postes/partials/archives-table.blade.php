<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom du poste</th>
                <th scope="col">Modèle</th>
                <th scope="col" data-sortable-column="numero_serie">N° de série</th>
                <th scope="col">Site</th>
                <th scope="col">Service</th>
                <th scope="col">Système</th>
                <th scope="col">Utilisateurs</th>
                <th scope="col" data-sortable-column="deleted_at">Archivé le</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[processeur_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                        <option value="">Processeur…</option>
                        @foreach ($processeurs as $processeurId => $processeurLibelle)
                            <option value="{{ $processeurId }}" @selected(($search['processeur_id'] ?? '') == $processeurId)>
                                {{ $processeurLibelle }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="text" name="s[numero_serie]" value="{{ $search['numero_serie'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <select name="s[site_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($sites as $siteId => $siteNom)
                            <option value="{{ $siteId }}" @selected(($search['site_id'] ?? '') == $siteId)>{{ $siteNom }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="s[service_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($services as $serviceId => $serviceNom)
                            <option value="{{ $serviceId }}" @selected(($search['service_id'] ?? '') == $serviceId)>{{ $serviceNom }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="s[os_id]" class="form-select form-select-sm select2" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach ($systemesExploitation as $osId => $osLibelle)
                            <option value="{{ $osId }}" @selected(($search['os_id'] ?? '') == $osId)>{{ $osLibelle }}</option>
                        @endforeach
                    </select>
                </td>
                <td colspan="3"></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($postes as $poste)
                <tr class="text-body-secondary">
                    <td><span class="listing-card__name" title="{{ $poste->nom }}">{!! highlight_search($poste->nom, $search, 'nom') !!}</span></td>
                    <td>{{ $poste->modelePoste?->libelleComplet() }}</td>
                    <td>{!! highlight_search($poste->numero_serie, $search, 'numero_serie') !!}</td>
                    <td>{{ $poste->site?->nom }}</td>
                    <td>{{ $poste->service?->nom }}</td>
                    <td>{{ $poste->os?->libelle }}</td>
                    <td>
                        @foreach ($poste->utilisateurs as $utilisateur)
                            <div>{{ $utilisateur->nomComplet() }}</div>
                        @endforeach
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $poste->deleted_at?->isoFormat('LLL') }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-restore
                                :url="route('admin.clients.postes.restore', [$client, $poste])"
                                :form-id="'poste-'.$poste->id"
                                :title="'Restaurer '.e($poste->nom)" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-body-secondary">Aucun poste archivé.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
