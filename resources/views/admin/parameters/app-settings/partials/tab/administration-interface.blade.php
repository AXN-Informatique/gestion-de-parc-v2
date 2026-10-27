@push('styles')
    <style>
        .admin-logo-upload-preview {
            display: inline-block;
            max-width: 100%;
            padding: .25rem;
        }
        .admin-logo-upload-preview img {
            display: block;
            max-width: 100%;
            height: auto;
        }
    </style>
@endpush

<div class="row">
    <div class="col-sm-6">
        <div class="mb-3">
            <label class="form-label">Fichier logo</label>
            <livewire:admin-logo-upload
                inputBaseName="admin_logo"
                savedFileDisk="images"
                :savedFilePath="settings('admin_logo') && Storage::disk('images')->exists(settings('admin_logo')) ? settings('admin_logo') : null"
                :acceptsMimeTypes="['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml']"
                :maxFileSize="2 * 1024 * 1024"
                :maxWidth="1200"
                :maxHeight="400"
                :showImagePreview="true"
            />
            <small class="form-text text-body-secondary">
                Dans la mesure du possible, préférez des images transparentes.
            </small>
        </div>
    </div><!-- .col-* -->
    <div class="col-sm-6">
        <div class="mb-3">
            <label for="admin_title" class="form-label">Titre</label>
            <input name="admin_title" type="text" id="admin_title" class="form-control" value="{{ old('admin_title', settings('admin_title')) }}">
            <small class="form-text text-body-secondary">
                Affiché dans l’entête si il n’y a pas de logo. Ou en texte alternatif du logo. Si vide c’est <code>APP_NAME</code> qui est utilisé.
            </small>
        </div><!-- .mb-3 -->
    </div><!-- .col-* -->
</div><!-- .row -->
