<div class="card card-outline card-primary">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Identification du poste</h2>
    </div>
    <div class="card-body">
        <div class="alert alert-info">
            Pour une machine virtuelle, reportez les informations de la machine physique hôte
            (n° de série, date d’achat, durée de garantie).
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom du poste <x-required-field-marker /></label>
                    <input type="text" name="nom" id="nom" maxlength="50"
                        value="{{ old('nom', $poste->nom) }}" class="form-control" required />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-5">
                <div class="mb-3">
                    <label for="modele_poste_id" class="form-label">Modèle</label>
                    <select name="modele_poste_id" id="modele_poste_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($modelesPostes as $modeleId => $modeleLibelle)
                            <option value="{{ $modeleId }}"
                                @selected(old('modele_poste_id', $poste->modele_poste_id) == $modeleId)>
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
                            <option value="{{ $siteId }}" @selected(old('site_id', $poste->site_id) == $siteId)>
                                {{ $siteNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="service_id" class="form-label">Service</label>
                    <select name="service_id" id="service_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($services as $serviceId => $serviceNom)
                            <option value="{{ $serviceId }}" @selected(old('service_id', $poste->service_id) == $serviceId)>
                                {{ $serviceNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="numero_serie" class="form-label">N° de série</label>
                    <input type="text" name="numero_serie" id="numero_serie" maxlength="100"
                        value="{{ old('numero_serie', $poste->numero_serie) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="date_achat" class="form-label">Date d’achat</label>
                    <input type="date" name="date_achat" id="date_achat"
                        value="{{ old('date_achat', $poste->date_achat?->format('Y-m-d')) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="duree_garantie_mois" class="form-label">Durée de garantie</label>
                    <div class="input-group">
                        <input type="number" name="duree_garantie_mois" id="duree_garantie_mois" min="0"
                            value="{{ old('duree_garantie_mois', $poste->duree_garantie_mois) }}" class="form-control" />
                        <span class="input-group-text">mois</span>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="mot_de_passe_bios" class="form-label">
                        <i class="fa-light fa-shield-halved" title="Donnée chiffrée en base"></i>
                        Mot de passe BIOS
                    </label>
                    <input type="text" name="mot_de_passe_bios" id="mot_de_passe_bios"
                        value="{{ old('mot_de_passe_bios', $poste->mot_de_passe_bios) }}"
                        class="form-control" autocomplete="off" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="notes" class="form-label">
                        <i class="fa-light fa-shield-halved" title="Donnée chiffrée en base"></i>
                        Détails / chronologie
                    </label>
                    <textarea name="notes" id="notes" rows="4" class="form-control">{{ old('notes', $poste->notes) }}</textarea>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Matériel</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-5">
                <div class="mb-3">
                    <label for="processeur_id" class="form-label">Processeur</label>
                    <select name="processeur_id" id="processeur_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($processeurs as $processeurId => $processeurLibelle)
                            <option value="{{ $processeurId }}"
                                @selected(old('processeur_id', $poste->processeur_id) == $processeurId)>
                                {{ $processeurLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="frequence_processeur" class="form-label">Fréquence</label>
                    <input type="text" name="frequence_processeur" id="frequence_processeur" maxlength="20"
                        value="{{ old('frequence_processeur', $poste->frequence_processeur) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="capacite_disque_dur_go" class="form-label">Disque dur</label>
                    <div class="input-group">
                        <input type="number" name="capacite_disque_dur_go" id="capacite_disque_dur_go" min="0"
                            value="{{ old('capacite_disque_dur_go', $poste->capacite_disque_dur_go) }}" class="form-control" />
                        <span class="input-group-text">Go</span>
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="capacite_memoire_mo" class="form-label">Mémoire</label>
                    <div class="input-group">
                        <input type="number" name="capacite_memoire_mo" id="capacite_memoire_mo" min="0"
                            value="{{ old('capacite_memoire_mo', $poste->capacite_memoire_mo) }}" class="form-control" />
                        <span class="input-group-text">Mo</span>
                    </div>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="type_memoire_id" class="form-label">Type de mémoire</label>
                    <select name="type_memoire_id" id="type_memoire_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($typesMemoire as $typeMemoireId => $typeMemoireLibelle)
                            <option value="{{ $typeMemoireId }}"
                                @selected(old('type_memoire_id', $poste->type_memoire_id) == $typeMemoireId)>
                                {{ $typeMemoireLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="nombre_emplacements_memoire" class="form-label">Emplacements mémoire</label>
                    <input type="number" name="nombre_emplacements_memoire" id="nombre_emplacements_memoire" min="0"
                        value="{{ old('nombre_emplacements_memoire', $poste->nombre_emplacements_memoire) }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="nombre_emplacements_libres" class="form-label">Dont libres</label>
                    <input type="number" name="nombre_emplacements_libres" id="nombre_emplacements_libres" min="0"
                        value="{{ old('nombre_emplacements_libres', $poste->nombre_emplacements_libres) }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Système d’exploitation</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="os_id" class="form-label">Système d’exploitation</label>
                    <select name="os_id" id="os_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($systemesExploitation as $osId => $osLibelle)
                            <option value="{{ $osId }}" @selected(old('os_id', $poste->os_id) == $osId)>
                                {{ $osLibelle }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="numero_serie_os" class="form-label">N° de série de l’OS</label>
                    <input type="text" name="numero_serie_os" id="numero_serie_os" maxlength="100"
                        value="{{ old('numero_serie_os', $poste->numero_serie_os) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.postes.list', array_merge(['client' => $client], session('clients-postes-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->
