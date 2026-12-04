<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="numero_ticket_client">N°</th>
                <th scope="col" data-sortable-column="titre">Titre / n° d’affaire</th>
                <th scope="col" data-sortable-column="date_demande">Demandée le</th>
                <th scope="col" class="text-end">Âge</th>
                <th scope="col">Matériel concerné</th>
                <th scope="col">État</th>
                <th scope="col" class="text-end">Comptes-rendus</th>
                <th scope="col" class="text-end" data-sortable-column="duree_totale_minutes">Temps total</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée : reprend les trois filtres cumulables du
                 legacy (titre/n° d'affaire, description, contenu des
                 comptes-rendus), complétés par l'état et le n° de ticket. --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[numero_ticket_client]"
                        value="{{ $search['numero_ticket_client'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td>
                    <input type="text" name="s[titre]" value="{{ $search['titre'] ?? '' }}"
                        class="form-control form-control-sm search-input" placeholder="Titre ou n° d’affaire" />
                </td>
                <td>
                    <input type="text" name="s[description]" value="{{ $search['description'] ?? '' }}"
                        class="form-control form-control-sm search-input" placeholder="Description" />
                </td>
                <td></td>
                <td>
                    <input type="text" name="s[compte_rendu]" value="{{ $search['compte_rendu'] ?? '' }}"
                        class="form-control form-control-sm search-input" placeholder="Compte-rendu" />
                </td>
                <td>
                    <select name="s[etat_id]" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tous les états</option>
                        @foreach ($etats as $etatId => $etatLibelle)
                            <option value="{{ $etatId }}" @selected(($search['etat_id'] ?? '') == $etatId)>
                                {{ $etatLibelle }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($demandes as $demande)
                <tr>
                    <td>{{ $demande->numero_ticket_client ?: '—' }}</td>
                    <td>
                        {{-- Une demande archivée n'est pas modifiable (la route
                             d'édition ne résout pas la corbeille) : pas de lien. --}}
                        @if ($demande->trashed())
                            <span class="table-title">
                                {!! $demande->titre ? highlight_search($demande->titre, $search, 'titre') : '<em>Sans titre</em>' !!}
                            </span>
                        @else
                            <a href="{{ route('admin.clients.demandes-interventions.edit', [$client, $demande]) }}" class="table-title">
                                {!! $demande->titre ? highlight_search($demande->titre, $search, 'titre') : '<em>Sans titre</em>' !!}
                            </a>
                        @endif
                        @if ($demande->numero_affaire)
                            <div class="text-body-secondary small">Affaire {{ $demande->numero_affaire }}</div>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $demande->date_demande?->format('d/m/Y') ?: '—' }}</td>
                    <td class="text-nowrap table-figure">{{ $demande->ageCourt() }}</td>
                    <td>
                        {{-- Relation polymorphique : le libellé dépend du modèle
                             rattaché (Poste/Imprimante portent `nom`, les
                             éléments réseau/télécom portent `libelle`). --}}
                        @if ($demande->elementable)
                            {{ $demande->elementable->nom ?? $demande->elementable->libelle ?? '—' }}
                        @else
                            <span class="text-body-secondary">Parc général</span>
                        @endif
                    </td>
                    <td>
                        @if ($demande->etat)
                            <span class="status-dot">{{ $demande->etat->libelle }}</span>
                        @else
                            <span class="text-body-secondary">—</span>
                        @endif
                    </td>
                    <td class="table-figure">{{ $demande->interventions_count }}</td>
                    <td class="text-nowrap table-figure">{{ duree_heures_minutes($demande->duree_totale_minutes) }}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            @if ($demande->trashed())
                                <x-btn-restore
                                    :url="route('admin.clients.demandes-interventions.restore', [$client, $demande])"
                                    :form-id="'demande-'.$demande->id"
                                    title="Restaurer cette demande" />
                            @else
                                <x-btn-edit
                                    :url="route('admin.clients.demandes-interventions.edit', [$client, $demande])"
                                    title="Modifier cette demande" />
                                <x-btn-archive
                                    :url="route('admin.clients.demandes-interventions.archive', [$client, $demande])"
                                    :form-id="'demande-'.$demande->id"
                                    title="Archiver cette demande"
                                    confirm="Archiver cette demande d’intervention ? Elle quittera les listes, ses comptes-rendus sont conservés." />
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-body-secondary">
                        {{ request()->routeIs('*.archives') ? 'Aucune demande d’intervention archivée.' : 'Aucune demande d’intervention.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
