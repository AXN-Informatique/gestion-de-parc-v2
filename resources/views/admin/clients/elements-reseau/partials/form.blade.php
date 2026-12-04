{{--
    Corps de la modale de création / modification d'un élément réseau.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ, $elementReseau->{$champ}) : $elementReseau->{$champ};
@endphp
<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="libelle_{{ $formKey }}" class="form-label">Libellé de l’élément <x-required-field-marker /></label>
            <input type="text" name="libelle" id="libelle_{{ $formKey }}" maxlength="100"
                value="{{ $valeur('libelle') }}" class="form-control @if ($useOld) @error('libelle') is-invalid @enderror @endif" required />
            @if ($useOld) @error('libelle') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="adresse_ip_{{ $formKey }}" class="form-label">Adresse IP</label>
            {{-- Le legacy saisissait quatre octets séparés, recomposés à
                 l'enregistrement : un champ unique le remplace ici. --}}
            <input type="text" name="adresse_ip" id="adresse_ip_{{ $formKey }}" maxlength="15" inputmode="numeric"
                placeholder="192.168.0.1"
                value="{{ $valeur('adresse_ip') }}" class="form-control @if ($useOld) @error('adresse_ip') is-invalid @enderror @endif" />
            @if ($useOld) @error('adresse_ip') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="mb-3">
    <label for="caracteristiques_{{ $formKey }}" class="form-label">
        Caractéristiques <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
    </label>
    <textarea name="caracteristiques" id="caracteristiques_{{ $formKey }}" rows="6"
        class="form-control @if ($useOld) @error('caracteristiques') is-invalid @enderror @endif">{{ $valeur('caracteristiques') }}</textarea>
    @if ($useOld) @error('caracteristiques') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
    <div class="form-text">Caractéristiques techniques, chiffrées en base de données.</div>
</div>

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
