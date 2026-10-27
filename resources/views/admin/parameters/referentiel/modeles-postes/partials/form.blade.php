{{--
    Corps de la modale de création / modification d'un modèle de poste.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
<div class="row">
    <div class="col-md-4">
        <div class="mb-3">
            <label for="marque_id_{{ $formKey }}" class="form-label">Marque <x-required-field-marker /></label>
            <select name="marque_id" id="marque_id_{{ $formKey }}" class="form-select" required>
                <option value=""></option>
                @foreach ($marques as $id => $libelle)
                    <option value="{{ $id }}"
                        @selected(($useOld ? old('marque_id', $modelePoste->marque_id) : $modelePoste->marque_id) == $id)>
                        {{ $libelle }}
                    </option>
                @endforeach
            </select>
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="type_poste_id_{{ $formKey }}" class="form-label">Type de poste <x-required-field-marker /></label>
            <select name="type_poste_id" id="type_poste_id_{{ $formKey }}" class="form-select" required>
                <option value=""></option>
                @foreach ($typesPostes as $id => $libelle)
                    <option value="{{ $id }}"
                        @selected(($useOld ? old('type_poste_id', $modelePoste->type_poste_id) : $modelePoste->type_poste_id) == $id)>
                        {{ $libelle }}
                    </option>
                @endforeach
            </select>
            @if ($modelePoste->exists)
                <div class="form-text text-warning">
                    Modifier le type de poste peut changer l’obligation d’écran des postes rattachés à ce modèle,
                    et donc leur indicateur « fiche complète ».
                </div>
            @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="modele_{{ $formKey }}" class="form-label">Modèle</label>
            <input type="text" name="modele" id="modele_{{ $formKey }}" maxlength="100"
                value="{{ $useOld ? old('modele', $modelePoste->modele) : $modelePoste->modele }}"
                class="form-control" />
            <div class="form-text">
                Facultatif. Le triplet marque / type de poste / modèle doit être unique.
            </div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
