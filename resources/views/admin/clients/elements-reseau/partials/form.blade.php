<div class="card card-outline card-primary">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label for="libelle" class="form-label">Libellé de l’élément <x-required-field-marker /></label>
                    <input type="text" name="libelle" id="libelle" maxlength="100"
                        value="{{ old('libelle', $elementReseau->libelle) }}" class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="adresse_ip" class="form-label">Adresse IP</label>
                    {{-- Le legacy saisissait quatre octets séparés, recomposés à
                         l'enregistrement : un champ unique le remplace ici. --}}
                    <input type="text" name="adresse_ip" id="adresse_ip" maxlength="15" inputmode="numeric"
                        placeholder="192.168.0.1"
                        value="{{ old('adresse_ip', $elementReseau->adresse_ip) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="caracteristiques" class="form-label">
                        Caractéristiques <i class="fa-light fa-shield-halved text-body-secondary" title="Donnée chiffrée en base"></i>
                    </label>
                    <textarea name="caracteristiques" id="caracteristiques" rows="8" class="form-control">{{ old('caracteristiques', $elementReseau->caracteristiques) }}</textarea>
                    <div class="form-text">Caractéristiques techniques, chiffrées en base de données.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.elements-reseau.list', array_merge(['client' => $client], session('clients-elements-reseau-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
