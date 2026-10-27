<fieldset>
    <legend>Informations société</legend>
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="forme_juridique" class="form-label">Forme juridique</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-tag"></i>
                    </div>
                    <input name="forme_juridique" type="text" id="forme_juridique" class="form-control" value="{{ old('forme_juridique', settings('forme_juridique')) }}">
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="raison_sociale" class="form-label">Raison sociale</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-address-card"></i>
                    </div>
                    <input name="raison_sociale" type="text" id="raison_sociale" class="form-control" value="{{ old('raison_sociale', settings('raison_sociale')) }}">
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="raison_sociale_complement" class="form-label">Complément raison sociale</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-address-card"></i>
                    </div>
                    <input name="raison_sociale_complement" type="text" id="raison_sociale_complement" class="form-control" value="{{ old('raison_sociale_complement', settings('raison_sociale_complement')) }}">
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="siret" class="form-label">Siret</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-building"></i>
                    </div>
                    <input name="siret" type="text" id="siret" class="form-control" value="{{ old('siret', settings('siret')) }}">
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="code_ape" class="form-label">Code APE</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-brackets"></i>
                    </div>
                    <input name="code_ape" type="text" id="code_ape" class="form-control" value="{{ old('code_ape', settings('code_ape')) }}">
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="numero_tva_intracommunautaire" class="form-label">Numéro de TVA intracommunautaire</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-money-check-edit"></i>
                    </div>
                    <input name="numero_tva_intracommunautaire" type="text" id="numero_tva_intracommunautaire" class="form-control" value="{{ old('numero_tva_intracommunautaire', settings('numero_tva_intracommunautaire')) }}">
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
</fieldset>
