{{--
    Corps de la modale de création / modification d'un service interne.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ, $service->{$champ}) : $service->{$champ};
@endphp
<div class="mb-3">
    <label for="nom_{{ $formKey }}" class="form-label">Nom du service <x-required-field-marker /></label>
    <input type="text" name="nom" id="nom_{{ $formKey }}" maxlength="50"
        value="{{ $valeur('nom') }}" class="form-control @if ($useOld) @error('nom') is-invalid @enderror @endif" required />
    @if ($useOld) @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
</div>

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
