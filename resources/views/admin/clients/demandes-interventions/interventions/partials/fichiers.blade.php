{{-- Fichiers joints du compte-rendu (legacy `clt_tache_fichier_pop.php` en
     contexte « intervention » et `clt_tache_fichier_telechargement.php`). Même
     structure que les fichiers de la demande, sur une collection et un disque
     distincts. --}}
<div class="card mb-3">
    <div class="card-header card-section-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-paperclip"></i> Fichiers joints au compte-rendu
        </h2>
        <span class="card-meta">{{ $fichiers->count() }} au total</span>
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
                                <a href="{{ route('admin.clients.demandes-interventions.interventions.fichiers.download', [$client, $demande, $intervention, $fichier]) }}">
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
                                    <a href="{{ route('admin.clients.demandes-interventions.interventions.fichiers.download', [$client, $demande, $intervention, $fichier]) }}"
                                        class="btn btn-outline-secondary" title="Télécharger">
                                        <i class="fa-light fa-download"></i>
                                        <span class="visually-hidden">Télécharger</span>
                                    </a>
                                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse"
                                        data-bs-target="#intervention-fichier-{{ $fichier->id }}-modification"
                                        aria-expanded="false"
                                        aria-controls="intervention-fichier-{{ $fichier->id }}-modification"
                                        title="Modifier">
                                        <i class="fa-light fa-pen"></i>
                                        <span class="visually-hidden">Modifier</span>
                                    </button>
                                    <x-btn-destroy
                                        :url="route('admin.clients.demandes-interventions.interventions.fichiers.destroy', [$client, $demande, $intervention, $fichier])"
                                        :form-id="'suppression-intervention-fichier-'.$fichier->id"
                                        confirm="Ce fichier joint sera définitivement supprimé."
                                        title="Supprimer ce fichier joint"
                                        hide-text />
                                </div>
                            </td>
                        </tr>
                        <tr class="collapse" id="intervention-fichier-{{ $fichier->id }}-modification">
                            <td colspan="6" class="bg-body-tertiary">
                                <form action="{{ route('admin.clients.demandes-interventions.interventions.fichiers.update', [$client, $demande, $intervention, $fichier]) }}"
                                    method="POST" accept-charset="UTF-8" enctype="multipart/form-data" novalidate>
                                    @csrf
                                    @method('PUT')
                                    <div class="row align-items-end">
                                        <div class="col-md-5">
                                            <label for="intervention-fichier-titre-{{ $fichier->id }}" class="form-label">
                                                Titre <x-required-field-marker />
                                            </label>
                                            <input type="text" name="titre"
                                                id="intervention-fichier-titre-{{ $fichier->id }}" maxlength="250"
                                                required value="{{ $fichier->getCustomProperty('titre') }}"
                                                class="form-control" />
                                        </div><!-- .col-* -->
                                        <div class="col-md-5">
                                            <label for="intervention-fichier-{{ $fichier->id }}-remplacement"
                                                class="form-label">
                                                Remplacer le fichier
                                            </label>
                                            <input type="file" name="fichier"
                                                id="intervention-fichier-{{ $fichier->id }}-remplacement"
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
                                Aucun fichier joint à ce compte-rendu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->

        <h3 class="h6">Ajouter un fichier</h3>
        <form action="{{ route('admin.clients.demandes-interventions.interventions.fichiers.store', [$client, $demande, $intervention]) }}"
            method="POST" accept-charset="UTF-8" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="row align-items-end">
                <div class="col-md-5">
                    <label for="nouveau-intervention-fichier-titre" class="form-label">
                        Titre <x-required-field-marker />
                    </label>
                    <input type="text" name="titre" id="nouveau-intervention-fichier-titre" maxlength="250" required
                        value="{{ old('titre') }}" class="form-control" />
                </div><!-- .col-* -->
                <div class="col-md-5">
                    <label for="nouveau-intervention-fichier" class="form-label">
                        Fichier <x-required-field-marker />
                    </label>
                    <input type="file" name="fichier" id="nouveau-intervention-fichier" required class="form-control" />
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
