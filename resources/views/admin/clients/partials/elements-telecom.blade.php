{{-- Éléments télécom d'un client (fiche client, onglet Parc) : un Tom Select à
     saisie libre pour en créer plusieurs d'un coup, les existants en tags
     (× = suppression définitive).
     Données : ClientsController::edit() — elementsTelecom. --}}
@php($erreursLibelles = collect($errors->get('libelles'))->merge(collect($errors->get('libelles.*'))->flatten())->unique())
<div class="collapse w-100 {{ $erreursLibelles->isNotEmpty() ? 'show' : '' }}" id="apercu-elements-telecom">
    <div class="apercu-di">
        <form action="{{ route('admin.clients.elements-telecom.store', $client) }}" method="POST" accept-charset="UTF-8" novalidate class="mb-3">
            @csrf
            <label for="element-telecom-libelles" class="form-label">Ajouter des éléments télécom</label>
            <div class="input-group">
                {{-- Saisie libre (data-tom-select-create) : chaque désignation tapée devient une option sélectionnée. --}}
                <select id="element-telecom-libelles" name="libelles[]" multiple data-tom-select-create
                    class="form-select @if ($erreursLibelles->isNotEmpty()) is-invalid @endif"
                    aria-describedby="element-telecom-aide">
                    @foreach ((array) old('libelles', []) as $libelle)
                        <option value="{{ $libelle }}" selected>{{ $libelle }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary"><i class="fa-light fa-plus" aria-hidden="true"></i> Ajouter</button>
            </div>
            @foreach ($erreursLibelles as $erreur)
                <div class="text-danger small mt-1">{{ $erreur }}</div>
            @endforeach
            <div id="element-telecom-aide" class="form-text">Tapez une désignation puis Entrée ; répétez pour en créer plusieurs, puis « Ajouter ».</div>
        </form>

        @if ($elementsTelecom->isEmpty())
            <p class="text-body-secondary mb-0">Aucun élément télécom.</p>
        @else
            <ul class="list-unstyled d-flex flex-wrap gap-2 mb-0" aria-label="{{ $elementsTelecom->count() }} éléments télécom">
                @foreach ($elementsTelecom as $elementTelecom)
                    <li>
                        <form action="{{ route('admin.clients.elements-telecom.destroy', [$client, $elementTelecom]) }}" method="POST"
                            onsubmit="return confirm(@js('Supprimer définitivement « '.$elementTelecom->libelle.' » ?'))">
                            @csrf
                            @method('DELETE')
                            <span class="badge text-bg-light border d-inline-flex align-items-center gap-2 fs-6 fw-normal">
                                {{ $elementTelecom->libelle }}
                                <button type="submit" class="btn-close small" aria-label="Supprimer {{ $elementTelecom->libelle }}"></button>
                            </span>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
