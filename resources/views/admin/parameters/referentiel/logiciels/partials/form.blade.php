{{--
    Corps de la modale de création / modification d'un logiciel.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
<div class="row">
    <div class="col-md-7">
        <div class="mb-3">
            <label for="nom_{{ $formKey }}" class="form-label">Nom <x-required-field-marker /></label>
            <input type="text" name="nom" id="nom_{{ $formKey }}" maxlength="100"
                value="{{ $useOld ? old('nom', $logiciel->nom) : $logiciel->nom }}"
                class="form-control" required />
        </div>
    </div><!-- .col-* -->
    <div class="col-md-5">
        <div class="mb-3">
            <label for="editeur_id_{{ $formKey }}" class="form-label">Éditeur</label>
            <select name="editeur_id" id="editeur_id_{{ $formKey }}" class="form-select">
                <option value="">—</option>
                @foreach ($editeurs as $editeurId => $editeurLibelle)
                    <option value="{{ $editeurId }}"
                        @selected(($useOld ? old('editeur_id', $logiciel->editeur_id) : $logiciel->editeur_id) == $editeurId)>
                        {{ $editeurLibelle }}
                    </option>
                @endforeach
            </select>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="row">
    <div class="col-12">
        <div class="mb-3">
            <label for="description_{{ $formKey }}" class="form-label">Description</label>
            <textarea name="description" id="description_{{ $formKey }}" rows="5"
                class="form-control">{{ $useOld ? old('description', $logiciel->description) : $logiciel->description }}</textarea>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
