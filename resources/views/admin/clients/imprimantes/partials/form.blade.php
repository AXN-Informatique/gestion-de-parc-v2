<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-5">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom de l’imprimante <x-required-field-marker /></label>
                    <input type="text" name="nom" id="nom" maxlength="100"
                        value="{{ old('nom', $imprimante->nom) }}" class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="modele_imprimante_id" class="form-label">Modèle</label>
                    <select name="modele_imprimante_id" id="modele_imprimante_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($modelesImprimantes as $modeleId => $modeleLibelle)
                            <option value="{{ $modeleId }}"
                                @selected(old('modele_imprimante_id', $imprimante->modele_imprimante_id) == $modeleId)>
                                {{ $modeleLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="site_id" class="form-label">Site</label>
                    <select name="site_id" id="site_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($sites as $siteId => $siteNom)
                            <option value="{{ $siteId }}" @selected(old('site_id', $imprimante->site_id) == $siteId)>
                                {{ $siteNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="numero_serie" class="form-label">N° de série</label>
                    <input type="text" name="numero_serie" id="numero_serie" maxlength="100"
                        value="{{ old('numero_serie', $imprimante->numero_serie) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="chemin_reseau" class="form-label">Chemin réseau</label>
                    <input type="text" name="chemin_reseau" id="chemin_reseau" maxlength="255"
                        value="{{ old('chemin_reseau', $imprimante->chemin_reseau) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="commentaires" class="form-label">
                        Commentaires AXN <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
                    </label>
                    <textarea name="commentaires" id="commentaires" rows="6" class="form-control">{{ old('commentaires', $imprimante->commentaires) }}</textarea>
                    <div class="form-text">Commentaires internes AXN, chiffrés en base de données.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.imprimantes.list', array_merge(['client' => $client], session('clients-imprimantes-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
