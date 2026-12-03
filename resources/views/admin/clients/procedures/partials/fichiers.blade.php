{{-- Fichiers joints de la procédure (legacy `procedure_fichier_pop.php`,
     `procedure_fichier_telechargement.php` et le bloc « Fichiers attachés » de
     `procedure.php`). Les popups sont remplacées par des formulaires dépliants
     Bootstrap 5 : pas de fenêtre détachée, donc plus de page échappant au
     contrôle d'accès du domaine. --}}
<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-paperclip"></i> Fichiers joints
            <span class="badge text-bg-secondary">{{ $fichiers->count() }}</span>
        </h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">Titre</th>
                        <th scope="col">Fichier</th>
                        <th scope="col">Taille</th>
                        <th scope="col">Ajouté le</th>
                        <th scope="col">Révisé le</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($fichiers as $fichier)
                        <tr>
                            <td>{{ $fichier->getCustomProperty('titre') ?: '—' }}</td>
                            <td>
                                <a href="{{ route('admin.clients.procedures.fichiers.download', [$client, $procedure, $fichier]) }}">
                                    {{ $fichier->file_name }}
                                </a>
                            </td>
                            <td class="text-nowrap">{{ $fichier->human_readable_size }}</td>
                            <td class="text-nowrap">{{ $fichier->created_at?->format('d/m/Y') ?: '—' }}</td>
                            <td class="text-nowrap">
                                {{ $fichier->getCustomProperty('date_revision')
                                    ? \Illuminate\Support\Carbon::parse($fichier->getCustomProperty('date_revision'))->format('d/m/Y')
                                    : '—' }}
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.clients.procedures.fichiers.download', [$client, $procedure, $fichier]) }}"
                                        class="btn btn-outline-secondary" title="Télécharger">
                                        <i class="fa-light fa-download"></i>
                                        <span class="visually-hidden">Télécharger</span>
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse"
                                        data-bs-target="#fichier-{{ $fichier->id }}-modification"
                                        aria-expanded="false" aria-controls="fichier-{{ $fichier->id }}-modification"
                                        title="Modifier">
                                        <i class="fa-light fa-pen"></i>
                                        <span class="visually-hidden">Modifier</span>
                                    </button>
                                    <x-btn-destroy
                                        :url="route('admin.clients.procedures.fichiers.destroy', [$client, $procedure, $fichier])"
                                        :form-id="'suppression-fichier-'.$fichier->id"
                                        confirm="Ce fichier joint sera définitivement supprimé."
                                        title="Supprimer ce fichier joint"
                                        hide-text />
                                </div>
                            </td>
                        </tr>
                        <tr class="collapse" id="fichier-{{ $fichier->id }}-modification">
                            <td colspan="6" class="bg-body-tertiary">
                                <form action="{{ route('admin.clients.procedures.fichiers.update', [$client, $procedure, $fichier]) }}"
                                    method="POST" accept-charset="UTF-8" enctype="multipart/form-data" novalidate>
                                    @csrf
                                    @method('PUT')
                                    <div class="row align-items-end">
                                        <div class="col-md-5">
                                            <label for="titre-{{ $fichier->id }}" class="form-label">
                                                Titre <x-required-field-marker />
                                            </label>
                                            <input type="text" name="titre" id="titre-{{ $fichier->id }}" maxlength="250"
                                                required value="{{ $fichier->getCustomProperty('titre') }}"
                                                class="form-control" />
                                        </div><!-- .col-* -->
                                        <div class="col-md-5">
                                            <label for="fichier-{{ $fichier->id }}-remplacement" class="form-label">
                                                Remplacer le fichier
                                            </label>
                                            <input type="file" name="fichier" id="fichier-{{ $fichier->id }}-remplacement"
                                                class="form-control" />
                                            <div class="form-text">Facultatif — 20 Mo maximum.</div>
                                        </div><!-- .col-* -->
                                        <div class="col-md-2 mb-3">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="fa-light fa-floppy-disk"></i> Enregistrer
                                            </button>
                                        </div><!-- .col-* -->
                                    </div><!-- .row -->
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">
                                Aucun fichier joint à cette procédure.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->

        <h3 class="h6">Ajouter un fichier</h3>
        <form action="{{ route('admin.clients.procedures.fichiers.store', [$client, $procedure]) }}" method="POST"
            accept-charset="UTF-8" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="row align-items-end">
                <div class="col-md-5">
                    <label for="nouveau-fichier-titre" class="form-label">Titre <x-required-field-marker /></label>
                    <input type="text" name="titre" id="nouveau-fichier-titre" maxlength="250" required
                        value="{{ old('titre') }}" class="form-control" />
                </div><!-- .col-* -->
                <div class="col-md-5">
                    <label for="nouveau-fichier" class="form-label">Fichier <x-required-field-marker /></label>
                    <input type="file" name="fichier" id="nouveau-fichier" required class="form-control" />
                    <div class="form-text">20 Mo maximum, tous formats sauf pages web, SVG et scripts serveur.</div>
                </div><!-- .col-* -->
                <div class="col-md-2 mb-3">
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="fa-light fa-plus"></i> Ajouter
                    </button>
                </div><!-- .col-* -->
            </div><!-- .row -->
        </form>
    </div><!-- .card-body -->
</div><!-- .card -->
