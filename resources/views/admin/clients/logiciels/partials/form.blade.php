<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="logiciel_id" class="form-label">Logiciel <x-required-field-marker /></label>
                    <select name="logiciel_id" id="logiciel_id" class="form-select" required>
                        <option value=""></option>
                        @foreach ($logiciels as $logicielId => $logicielLibelle)
                            <option value="{{ $logicielId }}"
                                @selected(old('logiciel_id', $clientLogiciel->logiciel_id) == $logicielId)>
                                {{ $logicielLibelle }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">
                        Le catalogue des logiciels se gère dans
                        <a href="{!! route('admin.parameters.referentiel.logiciels.list') !!}">Paramètres &rsaquo; Logiciels</a>.
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="type_licence_id" class="form-label">Type de licence</label>
                    <select name="type_licence_id" id="type_licence_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($typesLicence as $typeId => $typeLibelle)
                            <option value="{{ $typeId }}"
                                @selected(old('type_licence_id', $clientLogiciel->type_licence_id) == $typeId)>
                                {{ $typeLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="numero_serie" class="form-label">N° de série</label>
                    <input type="text" name="numero_serie" id="numero_serie" maxlength="100"
                        value="{{ old('numero_serie', $clientLogiciel->numero_serie) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="date_achat" class="form-label">Date d’achat</label>
                    <input type="date" name="date_achat" id="date_achat"
                        value="{{ old('date_achat', $clientLogiciel->date_achat?->format('Y-m-d')) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="nombre_licences" class="form-label">Nombre de licences</label>
                    <input type="number" name="nombre_licences" id="nombre_licences" min="0" step="1"
                        value="{{ old('nombre_licences', $clientLogiciel->nombre_licences) }}" class="form-control" />
                    <div class="form-text">Nombre de postes que la licence autorise.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="commentaires" class="form-label">
                        Commentaires AXN <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
                    </label>
                    <textarea name="commentaires" id="commentaires" rows="6" class="form-control">{{ old('commentaires', $clientLogiciel->commentaires) }}</textarea>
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
            <x-btn-back-list :url="route('admin.clients.logiciels.list', array_merge(['client' => $client], session('clients-logiciels-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
