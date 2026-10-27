<div class="card card-outline card-primary">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Configuration réseau</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="protocole_id" class="form-label">Protocole <x-required-field-marker /></label>
                    <select name="protocole_id" id="protocole_id" class="form-select" required>
                        <option value="">—</option>
                        @foreach ($protocoles as $protocoleId => $protocoleLibelle)
                            <option value="{{ $protocoleId }}"
                                @selected(old('protocole_id', $protocole->protocole_id) == $protocoleId)>
                                {{ $protocoleLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="adresse_ip" class="form-label">Adresse IP</label>
                    <input type="text" name="adresse_ip" id="adresse_ip" maxlength="15"
                        value="{{ old('adresse_ip', $protocole->adresse_ip) }}" class="form-control"
                        placeholder="192.168.0.10" />
                    <div class="form-text">Laissée vide si l’adresse est attribuée par DHCP.</div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label d-block">Adressage</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="dhcp" id="dhcp" value="1" class="form-check-input"
                            @checked(old('dhcp', $protocole->dhcp)) />
                        <label for="dhcp" class="form-check-label">Adresse attribuée par DHCP</label>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="nom_ordinateur" class="form-label">Nom d’ordinateur</label>
                    <input type="text" name="nom_ordinateur" id="nom_ordinateur" maxlength="50"
                        value="{{ old('nom_ordinateur', $protocole->nom_ordinateur) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="domaine" class="form-label">Domaine</label>
                    <input type="text" name="domaine" id="domaine" maxlength="50"
                        value="{{ old('domaine', $protocole->domaine) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back :url="route('admin.clients.postes.edit', [$client, $poste])" text="Retour au poste" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
