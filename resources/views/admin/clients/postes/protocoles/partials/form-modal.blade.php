{{--
    Modale d'ajout d'une configuration réseau depuis la fiche poste.
    $useOld : vrai seulement quand cette modale a produit l'erreur de validation.
--}}
@php
    $valeur = fn (string $champ) => $useOld ? old($champ) : null;
@endphp

<x-form-modal
    class="fade"
    id="poste-protocoles-modal-create"
    title="Ajouter une configuration réseau"
    :action="route('admin.clients.postes.protocoles.store', [$client, $poste])"
    method="POST"
    size="lg"
    novalidate
>
    <input type="hidden" name="_modal" value="poste-protocole-create" />

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="modal_protocole_id" class="form-label">Protocole <x-required-field-marker /></label>
                <select name="protocole_id" id="modal_protocole_id"
                    class="form-select @if ($useOld) @error('protocole_id') is-invalid @enderror @endif" required>
                    <option value="">—</option>
                    @foreach ($protocoleOptions as $protocoleId => $protocoleLibelle)
                        <option value="{{ $protocoleId }}" @selected($valeur('protocole_id') == $protocoleId)>
                            {{ $protocoleLibelle }}
                        </option>
                    @endforeach
                </select>
                @if ($useOld) @error('protocole_id') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label d-block">Adressage</label>
                <div class="form-check form-switch">
                    <input type="checkbox" name="dhcp" id="modal_dhcp" value="1" class="form-check-input"
                        @checked($valeur('dhcp')) />
                    <label for="modal_dhcp" class="form-check-label">Adresse attribuée par DHCP</label>
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->

    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="modal_adresse_ip" class="form-label">Adresse IP</label>
                <input type="text" name="adresse_ip" id="modal_adresse_ip" maxlength="15"
                    value="{{ $valeur('adresse_ip') }}"
                    class="form-control @if ($useOld) @error('adresse_ip') is-invalid @enderror @endif"
                    placeholder="192.168.0.10" />
                @if ($useOld) @error('adresse_ip') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
                <div class="form-text">Laissée vide si DHCP.</div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="modal_nom_ordinateur" class="form-label">Nom d’ordinateur</label>
                <input type="text" name="nom_ordinateur" id="modal_nom_ordinateur" maxlength="50"
                    value="{{ $valeur('nom_ordinateur') }}" class="form-control" />
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="modal_domaine" class="form-label">Domaine</label>
                <input type="text" name="domaine" id="modal_domaine" maxlength="50"
                    value="{{ $valeur('domaine') }}" class="form-control" />
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
</x-form-modal>
