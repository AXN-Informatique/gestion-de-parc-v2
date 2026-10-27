{{--
    Tableau des procédures documentaires du client connecté.

    Mêmes colonnes que l'écran AXN, sans « Visible client » (toutes les lignes
    servies ici le sont par construction) ni actions de modification : côté
    portail la procédure s'ouvre en consultation seule.

    Le nombre de fichiers joints vient de `fichiers_count`, agrégé par le listing.

    Variables attendues : `$procedures`, `$search`.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">Titre</th>
                <th scope="col">Créée le</th>
                <th scope="col">Révisée le</th>
                <th scope="col">Fichiers joints</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($procedures as $procedure)
                <tr>
                    <td>
                        <a href="{!! route('espace-client.procedures.show', $procedure) !!}" class="fw-semibold">
                            {!! $procedure->titre ? highlight_search($procedure->titre, $search, 'titre') : '<em>Sans titre</em>' !!}
                        </a>
                    </td>
                    <td class="text-nowrap">{{ $procedure->date_creation?->format('d/m/Y') ?: '—' }}</td>
                    <td class="text-nowrap">{{ $procedure->date_revision?->format('d/m/Y') ?: '—' }}</td>
                    <td>
                        @if ($procedure->fichiers_count > 0)
                            <span class="badge text-bg-secondary">{{ $procedure->fichiers_count }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-show
                                :url="route('espace-client.procedures.show', $procedure)"
                                title="Consulter cette procédure" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-body-secondary">Aucune procédure disponible.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
