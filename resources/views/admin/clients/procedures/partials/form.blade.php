{{--
    Corps de la modale de création d'une procédure. La modification (et les
    fichiers joints) passe par la modale Livewire ModificationProcedureModal.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ) : $procedure->{$champ};
@endphp
<div class="row">
    <div class="col-md-8">
        <div class="mb-3">
            <label for="titre_{{ $formKey }}" class="form-label">Titre <x-required-field-marker /></label>
            <input type="text" name="titre" id="titre_{{ $formKey }}" maxlength="250" required
                value="{{ $valeur('titre') }}" class="form-control @if ($useOld) @error('titre') is-invalid @enderror @endif" />
            @if ($useOld) @error('titre') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label class="form-label d-block">Publication</label>
            <div class="form-check form-switch">
                <input type="checkbox" name="visible_client" id="visible_client_{{ $formKey }}" value="1"
                    class="form-check-input" @checked($useOld ? old('visible_client') : $procedure->visible_client) />
                <label for="visible_client_{{ $formKey }}" class="form-check-label">Visible par le client</label>
            </div>
            <div class="form-text">
                Sans effet tant que l’accès extranet client n’est pas rétabli.
            </div>
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="mb-3">
    <label for="description_{{ $formKey }}" class="form-label">
        Description <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
    </label>
    <textarea name="description" id="description_{{ $formKey }}" rows="12"
        class="form-control @if ($useOld) @error('description') is-invalid @enderror @endif">{{ $valeur('description') }}</textarea>
    @if ($useOld) @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
    <div class="form-text">Contenu de la procédure, chiffré en base de données.</div>
</div>

{{-- Le legacy affichait le même message : les fichiers ne peuvent être
     attachés qu'à une procédure déjà enregistrée. --}}
<div class="alert alert-info">
    <i class="fa-light fa-circle-info"></i>
    Enregistrez la procédure pour pouvoir y attacher des fichiers.
</div>

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
