{{--
    Corps de la modale de création / modification d'un élément de liste.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
<div class="row">
    <div class="col-md-5">
        <div class="mb-3">
            <label for="famille_{{ $formKey }}" class="form-label">Famille <x-required-field-marker /></label>
            <select name="famille" id="famille_{{ $formKey }}" class="form-select" required>
                <option value=""></option>
                @foreach ($familles as $valeur => $libelle)
                    <option value="{{ $valeur }}"
                        @selected(($useOld ? old('famille', $liste->famille?->value) : $liste->famille?->value) === $valeur)>
                        {{ $libelle }}
                    </option>
                @endforeach
            </select>
            @if ($liste->exists)
                {{-- D9 : le contrôle réel est fait à l'enregistrement, il coûte un
                     comptage par table référençante et ne peut pas être évalué pour
                     chacune des lignes de la liste. --}}
                <div class="form-text">
                    La famille n’est modifiable que tant que l’élément n’est utilisé par aucune fiche.
                </div>
            @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-7">
        <div class="mb-3">
            <label for="libelle_{{ $formKey }}" class="form-label">Libellé <x-required-field-marker /></label>
            <input type="text" name="libelle" id="libelle_{{ $formKey }}" maxlength="255"
                value="{{ $useOld ? old('libelle', $liste->libelle) : $liste->libelle }}"
                class="form-control" required />
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="row">
    <div class="col-md-7">
        <div class="mb-3">
            <label for="code_{{ $formKey }}" class="form-label">Code technique</label>
            <input type="text" name="code" id="code_{{ $formKey }}" maxlength="50"
                value="{{ $useOld ? old('code', $liste->code) : $liste->code }}" class="form-control" />
            <div class="form-text">
                Facultatif, unique dans la famille. Sert à référencer l’élément depuis le code applicatif
                sans dépendre de son libellé.
            </div>
        </div>
    </div><!-- .col-* -->
    <div class="col-md-5">
        <div class="mb-3">
            <label for="ordre_{{ $formKey }}" class="form-label">Ordre</label>
            <input type="number" name="ordre" id="ordre_{{ $formKey }}" min="0"
                value="{{ $useOld ? old('ordre', $liste->ordre ?? 0) : ($liste->ordre ?? 0) }}"
                class="form-control" />
            <div class="form-text">
                0 = pas d’ordre imposé : l’élément est trié alphabétiquement, après les éléments ordonnés.
            </div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
