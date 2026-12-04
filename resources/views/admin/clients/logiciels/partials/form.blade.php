{{--
    Corps de la modale de création / modification d'une licence.

    Une modale est rendue par ligne de la liste : les identifiants des champs sont
    suffixés par $formKey pour rester uniques dans la page, et $useOld n'est vrai
    que pour la modale qui a produit l'erreur de validation.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ, $clientLogiciel->{$champ}) : $clientLogiciel->{$champ};

    // Une modale est rendue par ligne : sans la permission « voir les clés de
    // licence », la clé complète ne doit jamais atteindre le HTML de la liste.
    // Le champ est alors désactivé (non soumis) : la clé existante n'est pas modifiée.
    $cleMasquee = $clientLogiciel->exists && ! auth()->user()?->can('view license keys');

    // Logiciel / type de licence déjà enregistrés mais désactivés depuis : ils
    // restent proposés sur leur propre fiche (RT-4d).
    if ($clientLogiciel->logiciel_id && ! isset($logiciels[$clientLogiciel->logiciel_id]) && $clientLogiciel->logiciel) {
        $logiciels[$clientLogiciel->logiciel_id] = $clientLogiciel->logiciel->editeur !== null
            ? $clientLogiciel->logiciel->nom.' — '.$clientLogiciel->logiciel->editeur->libelle
            : $clientLogiciel->logiciel->nom;
    }
    if ($clientLogiciel->type_licence_id && ! isset($typesLicence[$clientLogiciel->type_licence_id]) && $clientLogiciel->typeLicence) {
        $typesLicence[$clientLogiciel->type_licence_id] = $clientLogiciel->typeLicence->libelle;
    }
@endphp
<div class="row">
    <div class="col-md-7">
        <div class="mb-3">
            <label for="logiciel_id_{{ $formKey }}" class="form-label">Logiciel <x-required-field-marker /></label>
            <select name="logiciel_id" id="logiciel_id_{{ $formKey }}" class="form-select @if ($useOld) @error('logiciel_id') is-invalid @enderror @endif" required>
                <option value=""></option>
                @foreach ($logiciels as $logicielId => $logicielLibelle)
                    <option value="{{ $logicielId }}" @selected($valeur('logiciel_id') == $logicielId)>{{ $logicielLibelle }}</option>
                @endforeach
            </select>
            @if ($useOld) @error('logiciel_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
            <div class="form-text">
                Le catalogue des logiciels se gère dans
                <a href="{{ route('admin.parameters.referentiel.logiciels.list') }}">Paramètres &rsaquo; Logiciels</a>.
            </div>
        </div>
    </div><!-- .col-* -->
    <div class="col-md-5">
        <div class="mb-3">
            <label for="type_licence_id_{{ $formKey }}" class="form-label">Type de licence</label>
            <select name="type_licence_id" id="type_licence_id_{{ $formKey }}" class="form-select @if ($useOld) @error('type_licence_id') is-invalid @enderror @endif">
                <option value="">—</option>
                @foreach ($typesLicence as $typeId => $typeLibelle)
                    <option value="{{ $typeId }}" @selected($valeur('type_licence_id') == $typeId)>{{ $typeLibelle }}</option>
                @endforeach
            </select>
            @if ($useOld) @error('type_licence_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
</div><!-- .row -->

<div class="row">
    <div class="col-md-4">
        <div class="mb-3">
            <label for="numero_serie_{{ $formKey }}" class="form-label">N° de série</label>
            @if ($cleMasquee)
                <input type="text" id="numero_serie_{{ $formKey }}" disabled class="form-control font-monospace"
                    value="{{ $clientLogiciel->numero_serie ? '•••• '.mb_substr($clientLogiciel->numero_serie, -4) : '' }}" />
                <div class="form-text">Masquée : permission « voir les clés de licence » requise.</div>
            @else
                <input type="text" name="numero_serie" id="numero_serie_{{ $formKey }}" maxlength="100"
                    value="{{ $valeur('numero_serie') }}" class="form-control @if ($useOld) @error('numero_serie') is-invalid @enderror @endif" />
            @endif
            @if ($useOld) @error('numero_serie') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="date_achat_{{ $formKey }}" class="form-label">Date d’achat</label>
            <input type="date" name="date_achat" id="date_achat_{{ $formKey }}"
                value="{{ $useOld ? old('date_achat') : $clientLogiciel->date_achat?->format('Y-m-d') }}"
                class="form-control @if ($useOld) @error('date_achat') is-invalid @enderror @endif" />
            @if ($useOld) @error('date_achat') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
        </div>
    </div><!-- .col-* -->
    <div class="col-md-4">
        <div class="mb-3">
            <label for="nombre_licences_{{ $formKey }}" class="form-label">Nombre de licences</label>
            <input type="number" name="nombre_licences" id="nombre_licences_{{ $formKey }}" min="0" step="1"
                value="{{ $valeur('nombre_licences') }}" class="form-control @if ($useOld) @error('nombre_licences') is-invalid @enderror @endif" />
            @if ($useOld) @error('nombre_licences') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
            <div class="form-text">Nombre de postes que la licence autorise.</div>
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

@if ($clientLogiciel->exists)
    {{-- Postes sur lesquels la licence est installée (legacy `clt_logiciel.php`,
         qui séparait postes actifs et inactifs). L'association elle-même se pilote
         depuis la fiche poste, cet encart est en lecture seule. --}}
    <h3 class="h6 text-body-secondary mt-4 mb-2">
        <i class="fa-light fa-desktop"></i> Postes équipés
        <span class="badge text-bg-secondary">{{ $clientLogiciel->postes->count() }}</span>
    </h3>
    @if ($clientLogiciel->postes->isEmpty())
        <p class="text-body-secondary mb-3">Cette licence n’est installée sur aucun poste.</p>
    @else
        <p class="text-body-secondary small">L’installation se gère depuis la fiche du poste concerné.</p>
        <ul class="list-unstyled mb-3">
            @foreach ($clientLogiciel->postes->sortBy('nom') as $poste)
                <li @class(['mb-1', 'text-body-secondary' => ! $poste->actif])>
                    <a href="{{ route('admin.clients.postes.edit', [$client, $poste]) }}">{{ $poste->nom }}</a>
                    @if ($poste->site)
                        <span class="text-body-secondary">— {{ $poste->site->nom }}</span>
                    @endif
                    @unless ($poste->actif)
                        <span class="badge text-bg-warning">Inactif</span>
                    @endunless
                </li>
            @endforeach
        </ul>
    @endif
@endif

<div class="text-body-secondary small">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
