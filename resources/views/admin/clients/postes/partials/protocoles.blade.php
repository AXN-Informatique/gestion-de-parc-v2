<section class="card poste-assoc" id="poste-protocoles" aria-labelledby="poste-protocoles-titre">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
        <h2 class="card-title poste-assoc__title" id="poste-protocoles-titre">
            <i class="fa-light fa-network-wired" aria-hidden="true"></i>
            Configurations réseau
            <span class="poste-assoc__count">{{ $protocoles->count() }}</span>
        </h2>
        @can('create', \App\Models\PosteProtocole::class)
            <button type="button" class="btn btn-outline-primary btn-sm"
                data-bs-toggle="modal" data-bs-target="#poste-protocoles-modal-create">
                <i class="fa-light fa-plus" aria-hidden="true"></i> Ajouter<span class="visually-hidden"> une configuration réseau</span>
            </button>
        @endcan
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">Protocole</th>
                        <th scope="col">Adresse IP</th>
                        <th scope="col">Nom d’ordinateur</th>
                        <th scope="col">Domaine</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($protocoles as $protocole)
                        <tr>
                            <td>{{ $protocole->protocole?->libelle }}</td>
                            <td>
                                @if ($protocole->dhcp)
                                    <span class="badge text-bg-info">DHCP</span>
                                @else
                                    {{ $protocole->adresse_ip }}
                                @endif
                            </td>
                            <td>{{ $protocole->nom_ordinateur }}</td>
                            <td>{{ $protocole->domaine }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <x-btn-edit
                                        :url="route('admin.clients.postes.protocoles.edit', [$client, $poste, $protocole])"
                                        title="Modifier cette configuration réseau" />
                                    <x-btn-destroy
                                        :url="route('admin.clients.postes.protocoles.destroy', [$client, $poste, $protocole])"
                                        :form-id="'protocole-'.$protocole->id"
                                        confirm="Cette configuration réseau sera définitivement supprimée."
                                        title="Supprimer cette configuration réseau"
                                        hide-text />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-body-secondary py-3">
                                Aucune configuration réseau pour ce poste.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</section><!-- .card -->

@can('create', \App\Models\PosteProtocole::class)
    {{-- Modale d'ajout : réaffichée après une erreur de validation grâce au champ _modal. --}}
    @include('admin.clients.postes.protocoles.partials.form-modal', [
        'useOld' => old('_modal') === 'poste-protocole-create',
    ])

    @if (old('_modal') === 'poste-protocole-create')
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('poste-protocoles-modal-create')).show();
                });
            </script>
        @endpush
    @endif
@endcan
