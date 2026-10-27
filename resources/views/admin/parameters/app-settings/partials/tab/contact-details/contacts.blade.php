<fieldset>
    <legend>Contacts</legend>
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="telephone" class="form-label">Téléphone</label>
                <div class="input-group">
                    <input name="telephone" type="text" id="telephone" class="form-control" value="{{ old('telephone', settings('telephone')) }}">
                    @if (settings('telephone'))
                        <a href="tel:{{ settings('telephone_E164') }}" class="btn btn-primary"
                            data-bs-toggle="tooltip"
                            title="Appeler le {{ settings('telephone') }}">
                            <i class="fa-light fa-phone"></i>
                        </a>
                        <x-btn-copy
                            hide-text
                            :string="settings('telephone_E164')"
                            data-bs-toggle="tooltip"
                            :title="'Copier le numéro de téléphone '.e(settings('telephone_E164'))"
                        />
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="telephone_2" class="form-label">Téléphone 2</label>
                <div class="input-group">
                    <input name="telephone_2" type="text" id="telephone_2" class="form-control" value="{{ old('telephone_2', settings('telephone_2')) }}">
                    @if (settings('telephone_2'))
                        <a href="tel:{{ settings('telephone_2_E164') }}" class="btn btn-primary"
                            data-bs-toggle="tooltip"
                            title="Appeler le {{ settings('telephone_2') }}">
                            <i class="fa-light fa-phone"></i>
                        </a>
                        <x-btn-copy
                            hide-text
                            :string="settings('telephone_2_E164')"
                            data-bs-toggle="tooltip"
                            :title="'Copier le numéro de téléphone 2 '.e(settings('telephone_2_E164'))"
                        />
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-4">
            <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <div class="input-group">
                    <input name="email" type="email" id="email" class="form-control" value="{{ old('email', settings('email')) }}">
                    @if (settings('email'))
                        <a href="mailto:{{ settings('email') }}" class="btn btn-primary"
                            data-bs-toggle="tooltip"
                            title="Envoyer un e-mail à {{ settings('email') }}">
                            <i class="fa-light fa-envelope"></i>
                        </a>
                        <x-btn-copy
                            hide-text
                            target="#email"
                            data-bs-toggle="tooltip"
                            :title="'Copier l’adresse e-mail '.e(settings('email'))"
                        />
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="website" class="form-label">Site web</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-light fa-home"></i>
                    </div>
                    <input name="website" type="text" id="website" class="form-control" value="{{ old('website', settings('website')) }}">
                    @if (settings('website'))
                        <a href="{{ settings('website') }}" class="btn btn-primary" target="_blank">
                            <i class="fa-light fa-external-link"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="linkedin" class="form-label">LinkedIn</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-brands fa-linkedin"></i>
                    </div>
                    <input name="linkedin" type="text" id="linkedin" class="form-control" value="{{ old('linkedin', settings('linkedin')) }}">
                    @if (settings('linkedin'))
                        <a href="{{ settings('linkedin') }}" class="btn btn-primary" target="_blank">
                            <i class="fa-light fa-external-link"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="facebook" class="form-label">Facebook</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-brands fa-facebook"></i>
                    </div>
                    <input name="facebook" type="text" id="facebook" class="form-control" value="{{ old('facebook', settings('facebook')) }}">
                    @if (settings('facebook'))
                        <a href="{{ settings('facebook') }}" class="btn btn-primary" target="_blank">
                            <i class="fa-light fa-external-link"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="instagram" class="form-label">Instagram</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-brands fa-instagram"></i>
                    </div>
                    <input name="instagram" type="text" id="instagram" class="form-control" value="{{ old('instagram', settings('instagram')) }}">
                    @if (settings('instagram'))
                        <a href="{{ settings('instagram') }}" class="btn btn-primary" target="_blank">
                            <i class="fa-light fa-external-link"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="twitter" class="form-label">Twitter</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-brands fa-twitter"></i>
                    </div>
                    <input name="twitter" type="text" id="twitter" class="form-control" value="{{ old('twitter', settings('twitter')) }}">
                    @if (settings('twitter'))
                        <a href="{{ settings('twitter') }}" class="btn btn-primary" target="_blank">
                            <i class="fa-light fa-external-link"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
        <div class="col-md-6">
            <div class="mb-3">
                <label for="youtube" class="form-label">Chaine YouTube</label>
                <div class="input-group">
                    <div class="input-group-text">
                        <i class="fa-brands fa-youtube"></i>
                    </div>
                    <input name="youtube" type="text" id="youtube" class="form-control" value="{{ old('youtube', settings('youtube')) }}">
                    @if (settings('youtube'))
                        <a href="{{ settings('youtube') }}" class="btn btn-primary" target="_blank">
                            <i class="fa-light fa-external-link"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div><!-- .col-* -->
    </div><!-- .row -->
</fieldset>
