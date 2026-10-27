{{--
    Fichiers joints de la procédure, côté portail client — **téléchargement
    seul**.

    Le bloc homologue du back-office (`admin/clients/procedures/partials/fichiers`)
    porte en plus le dépôt, le renommage et la suppression : le legacy les
    réservait au profil AXN (`$ReadOnly == ""` dans `procedure.php`), il n'y a donc
    ici ni formulaire ni bouton d'action, et aucune route correspondante.

    Chaque lien repasse par la route de téléchargement, gardée par `view` sur la
    procédure — les fichiers sont sur un disque privé, jamais servis par une URL
    directe.

    Variables attendues : `$procedure`, `$fichiers`.
--}}
<div class="card mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-paperclip"></i> Fichiers joints
            <span class="badge text-bg-secondary">{{ $fichiers->count() }}</span>
        </h2>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border mb-0">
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
                                <a href="{!! route('espace-client.procedures.fichiers.download', [$procedure, $fichier]) !!}">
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
                                <a href="{!! route('espace-client.procedures.fichiers.download', [$procedure, $fichier]) !!}"
                                    class="btn btn-sm btn-outline-secondary" title="Télécharger">
                                    <i class="fa-light fa-download"></i>
                                    <span class="visually-hidden">Télécharger</span>
                                </a>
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
    </div><!-- .card-body -->
</div><!-- .card -->
