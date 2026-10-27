{{--
    Corps de la modale de création / modification d'un processeur.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="nom_{{ $formKey }}" class="form-label">Nom <x-required-field-marker /></label>
            <input type="text" name="nom" id="nom_{{ $formKey }}" maxlength="100"
                value="{{ $useOld ? old('nom', $processeur->nom) : $processeur->nom }}"
                class="form-control" required />
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label class="form-label d-block">Compatible Windows 11</label>
            <div class="form-check form-switch">
                <input type="checkbox" name="compatible_windows_11" id="compatible_windows_11_{{ $formKey }}"
                    value="1" class="form-check-input"
                    @checked($useOld
                        ? old('compatible_windows_11', $processeur->compatible_windows_11)
                        : $processeur->compatible_windows_11) />
                <label for="compatible_windows_11_{{ $formKey }}" class="form-check-label">Compatible</label>
            </div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
