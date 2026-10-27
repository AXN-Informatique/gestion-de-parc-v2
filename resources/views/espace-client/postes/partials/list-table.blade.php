{{--
    Tableau des postes du client connecté.

    Mêmes colonnes que l'écran AXN, sans les actions de modification et
    d'archivage : côté portail le poste s'ouvre en consultation.

    Variables attendues : `$postes`, `$search`.
--}}
<div class="table-responsive">
    <table class="table table-hover bg-white border">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">Nom du poste</th>
                <th scope="col">Modèle</th>
                <th scope="col">N° de série</th>
                <th scope="col">Site</th>
                <th scope="col">Service</th>
                <th scope="col">Système</th>
                <th scope="col">Utilisateurs</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($postes as $poste)
                <tr>
                    <td>
                        <a href="{!! route('espace-client.postes.show', $poste) !!}">
                            {!! $poste->nom ? highlight_search($poste->nom, $search, 'nom') : '<em>Sans nom</em>' !!}
                        </a>
                    </td>
                    <td>{{ $poste->modelePoste?->libelleComplet() ?: '—' }}</td>
                    <td>{!! $poste->numero_serie ? highlight_search($poste->numero_serie, $search, 'numero_serie') : '—' !!}</td>
                    <td>{{ $poste->site?->nom ?: '—' }}</td>
                    <td>{{ $poste->service?->nom ?: '—' }}</td>
                    <td>{{ $poste->os?->libelle ?: '—' }}</td>
                    <td>
                        @forelse ($poste->utilisateurs as $utilisateur)
                            <div>{{ $utilisateur->nomComplet() }}</div>
                        @empty
                            <span class="text-body-secondary">—</span>
                        @endforelse
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-show
                                :url="route('espace-client.postes.show', $poste)"
                                title="Consulter ce poste" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-body-secondary">Aucun poste.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
