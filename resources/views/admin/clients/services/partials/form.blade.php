<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom du service <x-required-field-marker /></label>
                    <input type="text" name="nom" id="nom" maxlength="50"
                        value="{{ old('nom', $service->nom) }}" class="form-control" required />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.services.list', array_merge(['client' => $client], session('clients-services-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
