<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="titre" class="form-label">Titre <x-required-field-marker /></label>
                    <input type="text" name="titre" id="titre" maxlength="250" required
                        value="{{ old('titre', $procedure->titre) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label d-block">Publication</label>
                    <div class="form-check form-switch">
                        <input type="checkbox" name="visible_client" id="visible_client" value="1"
                            class="form-check-input" @checked(old('visible_client', $procedure->visible_client)) />
                        <label for="visible_client" class="form-check-label">Visible par le client</label>
                    </div>
                    <div class="form-text">
                        Sans effet tant que l’accès extranet client n’est pas rétabli.
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-12">
                <div class="mb-3">
                    <label for="description" class="form-label">
                        Description <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
                    </label>
                    <textarea name="description" id="description" rows="16" class="form-control">{{ old('description', $procedure->description) }}</textarea>
                    <div class="form-text">Contenu de la procédure, chiffré en base de données.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        @if ($procedure->exists)
            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Date de création</label>
                        <input type="text" class="form-control-plaintext"
                            value="{{ $procedure->date_creation?->format('d/m/Y') ?: '—' }}" readonly />
                    </div>
                </div><!-- .col-* -->
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">Dernière révision</label>
                        <input type="text" class="form-control-plaintext"
                            value="{{ $procedure->date_revision?->format('d/m/Y') ?: '—' }}" readonly />
                        <div class="form-text">Mise à jour automatiquement à chaque enregistrement.</div>
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->
        @endif
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.procedures.list', array_merge(['client' => $client], session('procedures-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
