{{-- Comptes-rendus d'intervention rattachés à la demande (legacy `clt_tache.php`,
     boucle sur les interventions de la demande). Le détail de chaque
     compte-rendu a son propre écran : ce bloc n'est qu'un récapitulatif, comme
     le bloc « protocoles » de la fiche poste en Phase 3. --}}
<div class="card card-outline card-primary mt-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-screwdriver-wrench"></i> Comptes-rendus d’intervention
            <span class="badge text-bg-secondary">{{ $interventions->count() }}</span>
        </h2>
        <div class="btn-group btn-group-sm" role="group">
            <a href="{!! route('admin.clients.demandes-interventions.interventions.list', [$client, $demande]) !!}"
                class="btn btn-outline-secondary">
                <i class="fa-light fa-list"></i> Tout voir
            </a>
            <a href="{!! route('admin.clients.demandes-interventions.interventions.create', [$client, $demande]) !!}"
                class="btn btn-outline-primary">
                <i class="fa-light fa-plus"></i> Ajouter un compte-rendu
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover bg-white border mb-0">
                <thead>
                    <tr class="text-nowrap">
                        <th scope="col">N°</th>
                        <th scope="col">Réalisée le</th>
                        <th scope="col">Sujet</th>
                        <th scope="col">Compte-rendu</th>
                        <th scope="col">Temps total</th>
                        <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="align-middle">
                    @forelse ($interventions as $intervention)
                        <tr>
                            <td>{{ $intervention->numero_sequence }}</td>
                            <td class="text-nowrap">{{ $intervention->date_realisation?->format('d/m/Y') ?: '—' }}</td>
                            <td>{{ $intervention->sujet ?: '—' }}</td>
                            <td>{{ Str::limit((string) $intervention->compte_rendu, 80) ?: '—' }}</td>
                            <td class="text-nowrap">{{ duree_heures_minutes($intervention->dureeTotaleMinutes()) }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <x-btn-edit
                                        :url="route('admin.clients.demandes-interventions.interventions.edit', [$client, $demande, $intervention])"
                                        title="Modifier ce compte-rendu" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary">
                                Aucun compte-rendu pour cette demande.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div><!-- .table-responsive -->
    </div><!-- .card-body -->
</div><!-- .card -->
