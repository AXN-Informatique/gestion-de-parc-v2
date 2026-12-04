@extends('layouts.admin', [
    'title' => 'Supprimer définitivement : '.e($element->libelle),
    'titlePage' => 'Supprimer définitivement',
    'titlePageComplement' => $parametre->libellePluriel(),
])

@section('content')
    <div class="card">
        <div class="card-body">
            <p class="text-body-secondary mb-1">{{ $parametre->libelle() }} à supprimer</p>
            <p class="fs-4 fw-semibold mb-4">« {{ $element->libelle }} »</p>

            @if ($nombreDeReferences > 0)
                <p class="mb-2">
                    Cet élément est encore utilisé par <strong>{{ $nombreDeReferences }}</strong>
                    {{ $nombreDeReferences > 1 ? 'fiches' : 'fiche' }} :
                </p>
                <ul class="mb-4">
                    @foreach ($referencesParTable as $reference)
                        <li>{{ $reference['nombre'] }} {{ $reference['libelle'] }}</li>
                    @endforeach
                </ul>
            @else
                <p class="mb-4">Cet élément n’est utilisé par aucune fiche.</p>
            @endif

            <form id="parametre-simple-remplacer" action="{{ route('admin.parameters.referentiel.parametres-simples.destroy', [$parametre, $element->id]) }}" method="POST">
                @csrf
                @method('DELETE')
                @if ($nombreDeReferences > 0)
                    <div class="mb-4">
                        <label for="cible_id" class="form-label">
                            Rattacher ces fiches à <x-required-field-marker />
                        </label>
                        <select name="cible_id" id="cible_id" class="form-select" required>
                            <option value=""></option>
                            @foreach ($cibles as $cible)
                                <option value="{{ $cible->id }}">{{ $cible->libelleComplet() }}</option>
                            @endforeach
                        </select>
                        <div class="invalid-feedback">Choisissez l’élément auquel rattacher les fiches.</div>
                    </div>
                @endif

                <div class="alert alert-danger" role="alert">
                    <i class="fa-light fa-triangle-exclamation me-1" aria-hidden="true"></i>
                    La suppression est définitive : « {{ $element->libelle }} » ne pourra pas être restauré.
                    @if ($nombreDeReferences > 0)
                        Le rattachement des fiches et la suppression sont faits en une seule opération.
                    @endif
                </div>

                <div class="btn-group" role="group">
                    <button type="submit" class="btn btn-danger" id="parametre-simple-remplacer-bouton"
                        data-buk-confirm="{{ $nombreDeReferences > 0
                            ? 'Choisissez d’abord l’élément auquel rattacher les fiches.'
                            : 'Supprimer définitivement « '.e($element->libelle).' » ?' }}"
                        data-buk-confirm-modal="confirm-modal-parametre-simple-remplacer">
                        <i class="fa-light fa-trash" aria-hidden="true"></i>
                        {{ $nombreDeReferences > 0 ? 'Rattacher puis supprimer' : 'Supprimer définitivement' }}
                    </button>
                    <x-btn-cancel :url="route('admin.parameters.referentiel.parametres-simples.archives', $parametre)" />
                </div>
            </form>
        </div><!-- .card-body -->
    </div><!-- .card -->

    <x-confirm-modal id="confirm-modal-parametre-simple-remplacer" title="Confirmer la suppression définitive" confirmVariant="danger" />
@endsection

@if ($nombreDeReferences > 0)
    @push('onload')
        {{-- Le message de confirmation récapitule l'opération réellement demandée. --}}
        (function () {
            const bouton = document.getElementById('parametre-simple-remplacer-bouton');
            const libelle = @json($element->libelle);
            const nombre = @json($nombreDeReferences);
            const echapper = (texte) => {
                const element = document.createElement('span');
                element.textContent = texte;

                return element.innerHTML;
            };

            // Liste Tom Select (setup/tom-select.js) : sans cible choisie,
            // la liste est signalée et ouverte au lieu de la confirmation
            // (écouteur en capture : il passe avant celui de blade-ui-kit-bootstrap).
            const liste = document.getElementById('cible_id');

            bouton.addEventListener('click', (event) => {
                if (liste.value === '' || liste.value === undefined) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    window.tomSelect.basculerClasse(liste, 'is-invalid', true);
                    liste.tomselect?.focus();
                    liste.tomselect?.open();
                }
            }, true);

            liste.addEventListener('change', function () {
                const cible = this.value !== '' ? (this.selectedOptions[0]?.textContent.trim() ?? '') : '';

                window.tomSelect.basculerClasse(this, 'is-invalid', this.value === '');

                bouton.dataset.bukConfirm = this.value === ''
                    ? 'Choisissez d’abord l’élément auquel rattacher les fiches.'
                    : 'Rattacher ' + nombre + (nombre > 1 ? ' fiches' : ' fiche') + ' à « ' + echapper(cible)
                        + ' », puis supprimer définitivement « ' + echapper(libelle) + ' » ?';
            });
        })();
    @endpush
@endif
