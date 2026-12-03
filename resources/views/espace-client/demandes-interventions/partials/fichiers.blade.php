{{--
    Fichiers joints de la demande (legacy `clt_tache_fichier_pop.php` en contexte
    « demande », `clt_tache_fichier_telechargement.php` et le bloc « Fichiers
    attachés » de `clt_tache.php`).

    Le client dépose, renomme et supprime ses propres pièces jointes : ce sont
    les siennes, et le legacy le lui permettait déjà. Les actions repassent
    toutes par la policy `update` de la demande parente.

    Adapté de `admin.clients.demandes-interventions.partials.fichiers`, avec deux
    substitutions imposées par un layout sans JavaScript :
     - le formulaire de renommage est un `<details>` natif plutôt qu'un
       `collapse` Bootstrap ;
     - la suppression est un formulaire ordinaire confirmé par `confirm()`,
       plutôt que le composant `x-btn-destroy` et sa modale Bootstrap.

    Variables attendues : `$demande`, `$fichiers`.
--}}
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-paperclip"></i> Fichiers joints à la demande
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
                                <a href="{{ route('espace-client.demandes-interventions.fichiers.download', [$demande, $fichier]) }}">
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
                                    <a href="{{ route('espace-client.demandes-interventions.fichiers.download', [$demande, $fichier]) }}"
                                        class="btn btn-outline-secondary" title="Télécharger">
                                        <i class="fa-light fa-download"></i>
                                        <span class="visually-hidden">Télécharger</span>
                                    </a>
                                    <form action="{{ route('espace-client.demandes-interventions.fichiers.destroy', [$demande, $fichier]) }}"
                                        method="POST" class="mb-0"
                                        onsubmit="return confirm('Ce fichier joint sera définitivement supprimé. Continuer ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Supprimer">
                                            <i class="fa-light fa-trash"></i>
                                            <span class="visually-hidden">Supprimer</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="6" class="bg-body-tertiary">
                                <details>
                                    <summary class="small">Renommer ce fichier ou le remplacer</summary>
                                    <form action="{{ route('espace-client.demandes-interventions.fichiers.update', [$demande, $fichier]) }}"
                                        method="POST" accept-charset="UTF-8" enctype="multipart/form-data" novalidate
                                        class="mt-3">
                                        @csrf
                                        @method('PUT')
                                        <div class="row align-items-end">
                                            <div class="col-md-5">
                                                <label for="demande-fichier-titre-{{ $fichier->id }}" class="form-label">
                                                    Titre <x-required-field-marker />
                                                </label>
                                                <input type="text" name="titre"
                                                    id="demande-fichier-titre-{{ $fichier->id }}"
                                                    maxlength="250" required
                                                    value="{{ $fichier->getCustomProperty('titre') }}"
                                                    class="form-control" />
                                            </div><!-- .col-* -->
                                            <div class="col-md-5">
                                                <label for="demande-fichier-{{ $fichier->id }}-remplacement"
                                                    class="form-label">
                                                    Remplacer le fichier
                                                </label>
                                                <input type="file" name="fichier"
                                                    id="demande-fichier-{{ $fichier->id }}-remplacement"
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
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">
                                Aucun fichier joint à cette demande.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->

        <h3 class="h6">Ajouter un fichier</h3>
        <form action="{{ route('espace-client.demandes-interventions.fichiers.store', $demande) }}"
            method="POST" accept-charset="UTF-8" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="row align-items-end">
                <div class="col-md-5">
                    <label for="nouveau-demande-fichier-titre" class="form-label">
                        Titre <x-required-field-marker />
                    </label>
                    <input type="text" name="titre" id="nouveau-demande-fichier-titre" maxlength="250" required
                        value="{{ old('titre') }}" class="form-control" />
                </div><!-- .col-* -->
                <div class="col-md-5">
                    <label for="nouveau-demande-fichier" class="form-label">Fichier <x-required-field-marker /></label>
                    <input type="file" name="fichier" id="nouveau-demande-fichier" required class="form-control" />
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
