{{--
    Corps de la modale de création / modification d'un élément de paramètre simple.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation. L'ordre ne se saisit
    pas : il se règle par glisser-déposer dans la liste.
--}}
<div class="mb-3">
    <label for="libelle_{{ $formKey }}" class="form-label">Libellé <x-required-field-marker /></label>
    <input type="text" name="libelle" id="libelle_{{ $formKey }}" maxlength="255"
        value="{{ $useOld ? old('libelle', $element->libelle) : $element->libelle }}"
        class="form-control" required />
</div>

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
