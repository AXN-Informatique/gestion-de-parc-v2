<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="nom">Nom du service</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>

            {{-- Recherche avancée --}}
            <tr id="advanced-search" class="collapse {!! request('as') ? 'show' : '' !!}">
                <td>
                    <input type="text" name="s[nom]" value="{{ $search['nom'] ?? '' }}"
                        class="form-control form-control-sm search-input" />
                </td>
                <td></td>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($services as $service)
                <tr>
                    <td>
                        <a href="{!! route('admin.clients.services.edit', [$client, $service]) !!}" class="table-title listing-card__name" title="{{ $service->nom }}">
                            {!! highlight_search($service->nom, $search, 'nom') !!}
                        </a>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit
                                :url="route('admin.clients.services.edit', [$client, $service])"
                                :title="'Modifier '.e($service->nom)" />
                            <x-btn-archive
                                :url="route('admin.clients.services.archive', [$client, $service])"
                                :form-id="'service-'.$service->id"
                                :title="'Archiver '.e($service->nom)"
                                :confirm="'Archiver le service « '.e($service->nom).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-body-secondary">Aucun service.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
