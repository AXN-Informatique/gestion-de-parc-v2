<div class="card card-outline card-primary mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-network-wired"></i> Protocoles réseau
            <span class="badge text-bg-secondary">{{ $protocoles->count() }}</span>
        </h2>
        <a href="{!! route('admin.clients.postes.protocoles.create', [$client, $poste]) !!}"
            class="btn btn-outline-primary btn-sm">
            <i class="fa-light fa-plus"></i> Ajouter un protocole
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border mb-0">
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
                            <td colspan="5" class="text-center text-body-secondary">
                                Aucune configuration réseau pour ce poste.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</div><!-- .card -->
