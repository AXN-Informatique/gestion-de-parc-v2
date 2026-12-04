{{--
    Corps de la modale de création / modification d'un site.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ, $site->{$champ}) : $site->{$champ};
@endphp
<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="nom_{{ $formKey }}" class="form-label">Nom du site <x-required-field-marker /></label>
            <input type="text" name="nom" id="nom_{{ $formKey }}" maxlength="100"
                value="{{ $valeur('nom') }}" class="form-control @if ($useOld) @error('nom') is-invalid @enderror @endif" required />
            @if ($useOld) @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    @if ($site->exists)
        <div class="col-md-4">
            <div class="mb-3">
                <label class="form-label d-block">Actif</label>
                <div class="form-check form-switch">
                    <input type="checkbox" name="actif" id="actif_{{ $formKey }}" value="1" class="form-check-input"
                        @checked($useOld ? old('actif') : $site->actif) />
                    <label for="actif_{{ $formKey }}" class="form-check-label">Actif</label>
                </div>
            </div>
        </div><!-- .col-* -->
    @endif
</div><!-- .row -->

<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="adresse_{{ $formKey }}" class="form-label">Adresse</label>
            <input type="text" name="adresse" id="adresse_{{ $formKey }}" maxlength="100"
                value="{{ $valeur('adresse') }}" class="form-control @if ($useOld) @error('adresse') is-invalid @enderror @endif" />
            @if ($useOld) @error('adresse') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-2">
        <div class="mb-3">
            <label for="code_postal_{{ $formKey }}" class="form-label">Code postal</label>
            <input type="text" name="code_postal" id="code_postal_{{ $formKey }}" maxlength="10"
                value="{{ $valeur('code_postal') }}" class="form-control @if ($useOld) @error('code_postal') is-invalid @enderror @endif" />
            @if ($useOld) @error('code_postal') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="ville_{{ $formKey }}" class="form-label">Ville</label>
            <input type="text" name="ville" id="ville_{{ $formKey }}" maxlength="100"
                value="{{ $valeur('ville') }}" class="form-control @if ($useOld) @error('ville') is-invalid @enderror @endif" />
            @if ($useOld) @error('ville') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
