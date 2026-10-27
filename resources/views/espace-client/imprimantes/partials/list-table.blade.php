{{--
    Tableau des imprimantes du client connecté.

    Mêmes colonnes que l'écran AXN, sans les actions de modification et
    d'archivage : côté portail l'imprimante s'ouvre en consultation seule.

    Variables attendues : `$imprimantes`, `$search`.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">Imprimante</th>
                <th scope="col">N° de série</th>
                <th scope="col">Site</th>
                <th scope="col">Chemin réseau</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($imprimantes as $imprimante)
                <tr>
                    <td>
                        <a href="{!! route('espace-client.imprimantes.show', $imprimante) !!}" class="fw-semibold">
                            {!! $imprimante->nom ? highlight_search($imprimante->nom, $search, 'nom') : '<em>Sans nom</em>' !!}
                        </a>
                        <div class="small text-body-secondary">{{ $imprimante->modeleImprimante?->libelleComplet() ?: '—' }}</div>
                    </td>
                    <td>{!! $imprimante->numero_serie ? highlight_search($imprimante->numero_serie, $search, 'numero_serie') : '—' !!}</td>
                    <td>{{ $imprimante->site?->nom ?: '—' }}</td>
                    <td>
                        @if ($imprimante->chemin_reseau)
                            <span class="font-monospace small">{{ $imprimante->chemin_reseau }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-show
                                :url="route('espace-client.imprimantes.show', $imprimante)"
                                title="Consulter cette imprimante" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucune imprimante.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
