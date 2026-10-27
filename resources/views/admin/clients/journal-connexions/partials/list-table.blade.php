<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="login_at">Date et heure</th>
                <th scope="col" data-sortable-column="client_raison_sociale">Client</th>
                <th scope="col" data-sortable-column="identifiant_utilise">Identifiant utilisé</th>
                <th scope="col" data-sortable-column="ip_address">Adresse IP</th>
                <th scope="col">Navigateur</th>
                <th scope="col">Déconnexion</th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <div class="d-flex gap-1">
                        <input type="date" name="s[login_at_du]" value="{{ $search['login_at_du'] ?? '' }}"
                            class="form-control form-control-sm search-input" title="Connexions à partir du" />
                        <input type="date" name="s[login_at_au]" value="{{ $search['login_at_au'] ?? '' }}"
                            class="form-control form-control-sm search-input" title="Connexions jusqu’au" />
                    </div>
                </td>
                <td>
                    <input type="text" name="s[raison_sociale]" value="{{ $search['raison_sociale'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <input type="text" name="s[identifiant_connexion]" value="{{ $search['identifiant_connexion'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <input type="text" name="s[ip_address]" value="{{ $search['ip_address'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($connexions as $connexion)
                <tr>
                    <td class="text-nowrap listing-card__date">{{ $connexion->login_at?->format('d/m/Y H:i:s') }}</td>
                    <td>
                        <a href="{!! route('admin.clients.edit', $connexion->authenticatable_id) !!}" class="table-title listing-card__name" title="{{ $connexion->client_raison_sociale }}">
                            {!! highlight_search($connexion->client_raison_sociale, $search, 'raison_sociale') !!}
                        </a>
                    </td>
                    <td>{!! highlight_search($connexion->identifiant_utilise, $search, 'identifiant_connexion') !!}</td>
                    <td class="text-nowrap">{!! highlight_search($connexion->ip_address, $search, 'ip_address') !!}</td>
                    <td class="text-nowrap">
                        {{ $connexion->browser ?: '—' }}
                        @if ($connexion->platform)
                            <span class="text-body-secondary">({{ $connexion->platform }})</span>
                        @endif
                    </td>
                    <td class="text-nowrap listing-card__date">{{ $connexion->logout_at?->format('d/m/Y H:i:s') ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">Aucune connexion enregistrée.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
