<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="libelle" class="form-label">Désignation <x-required-field-marker /></label>
                    <input type="text" name="libelle" id="libelle" maxlength="255"
                        value="{{ old('libelle', $objetCompteRendu->libelle) }}" class="form-control" required />
                    <div class="form-text">
                        Proposée dans la liste « Objet de compte-rendu » des interventions de ce client.
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.objets-compte-rendu.list', array_merge(['client' => $client], session('objets-compte-rendu-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
