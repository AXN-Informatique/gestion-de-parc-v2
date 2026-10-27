<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom du site <x-required-field-marker /></label>
                    <input type="text" name="nom" id="nom" maxlength="100"
                        value="{{ old('nom', $site->nom) }}" class="form-control" required />
                </div>
            </div><!-- .col-* -->
            @if ($site->exists)
                <div class="col-md-3">
                    <div class="mb-3">
                        <label class="form-label d-block">Actif</label>
                        <div class="form-check form-switch">
                            <input type="checkbox" name="actif" id="actif" value="1" class="form-check-input"
                                @checked(old('actif', $site->actif)) />
                            <label for="actif" class="form-check-label">Actif</label>
                        </div>
                    </div>
                </div><!-- .col-* -->
            @endif
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="adresse" class="form-label">Adresse</label>
                    <input type="text" name="adresse" id="adresse" maxlength="100"
                        value="{{ old('adresse', $site->adresse) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-2">
                <div class="mb-3">
                    <label for="code_postal" class="form-label">Code postal</label>
                    <input type="text" name="code_postal" id="code_postal" maxlength="10"
                        value="{{ old('code_postal', $site->code_postal) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="ville" class="form-label">Ville</label>
                    <input type="text" name="ville" id="ville" maxlength="100"
                        value="{{ old('ville', $site->ville) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.sites.list', array_merge(['client' => $client], session('clients-sites-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
