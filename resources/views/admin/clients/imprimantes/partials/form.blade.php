{{--
    Corps de la modale de création / modification d'une imprimante.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ, $imprimante->{$champ}) : $imprimante->{$champ};

    // Site / modèle déjà enregistrés mais archivés ou désactivés depuis : ils
    // restent proposés sur leur propre fiche (RT-4d).
    if ($imprimante->site_id && ! isset($sites[$imprimante->site_id]) && $imprimante->site) {
        $sites[$imprimante->site_id] = $imprimante->site->nom;
    }
    if ($imprimante->modele_imprimante_id && ! isset($modelesImprimantes[$imprimante->modele_imprimante_id]) && $imprimante->modeleImprimante) {
        $modelesImprimantes[$imprimante->modele_imprimante_id] = $imprimante->modeleImprimante->libelleComplet();
    }
@endphp
<div class="row">
    <div class="col-md-6">
        <div class="mb-3">
            <label for="nom_{{ $formKey }}" class="form-label">Nom de l’imprimante <x-required-field-marker /></label>
            <input type="text" name="nom" id="nom_{{ $formKey }}" maxlength="100"
                value="{{ $valeur('nom') }}" class="form-control @if ($useOld) @error('nom') is-invalid @enderror @endif" required />
            @if ($useOld) @error('nom') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-6">
        <div class="mb-3">
            <label for="modele_imprimante_id_{{ $formKey }}" class="form-label">Modèle</label>
            <select name="modele_imprimante_id" id="modele_imprimante_id_{{ $formKey }}" class="form-select @if ($useOld) @error('modele_imprimante_id') is-invalid @enderror @endif">
                <option value="">—</option>
                @foreach ($modelesImprimantes as $modeleId => $modeleLibelle)
                    <option value="{{ $modeleId }}" @selected($valeur('modele_imprimante_id') == $modeleId)>{{ $modeleLibelle }}</option>
                @endforeach
            </select>
            @if ($useOld) @error('modele_imprimante_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="row">
    <div class="col-md-4">
        <div class="mb-3">
            <label for="site_id_{{ $formKey }}" class="form-label">Site</label>
            <select name="site_id" id="site_id_{{ $formKey }}" class="form-select @if ($useOld) @error('site_id') is-invalid @enderror @endif">
                <option value="">—</option>
                @foreach ($sites as $siteId => $siteNom)
                    <option value="{{ $siteId }}" @selected($valeur('site_id') == $siteId)>{{ $siteNom }}</option>
                @endforeach
            </select>
            @if ($useOld) @error('site_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="numero_serie_{{ $formKey }}" class="form-label">N° de série</label>
            <input type="text" name="numero_serie" id="numero_serie_{{ $formKey }}" maxlength="100"
                value="{{ $valeur('numero_serie') }}" class="form-control @if ($useOld) @error('numero_serie') is-invalid @enderror @endif" />
            @if ($useOld) @error('numero_serie') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="chemin_reseau_{{ $formKey }}" class="form-label">Chemin réseau</label>
            <input type="text" name="chemin_reseau" id="chemin_reseau_{{ $formKey }}" maxlength="255"
                value="{{ $valeur('chemin_reseau') }}" class="form-control @if ($useOld) @error('chemin_reseau') is-invalid @enderror @endif" />
            @if ($useOld) @error('chemin_reseau') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="mb-3">
    <label for="commentaires_{{ $formKey }}" class="form-label">
        Commentaires AXN <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
    </label>
    <textarea name="commentaires" id="commentaires_{{ $formKey }}" rows="5"
        class="form-control @if ($useOld) @error('commentaires') is-invalid @enderror @endif">{{ $valeur('commentaires') }}</textarea>
    @if ($useOld) @error('commentaires') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
    <div class="form-text">Commentaires internes AXN, chiffrés en base de données.</div>
</div>

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
