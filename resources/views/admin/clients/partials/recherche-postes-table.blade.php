{{-- Bloc de critères (legacy `recherche.php`, encadré « Recherche de postes »).
     Les 7 critères ne correspondent pas aux colonnes du tableau de résultats :
     ils vivent donc dans un bloc à part, et non dans la ligne de recherche
     avancée des autres listings. --}}
<div class="card bg-white border mb-3">
    <div class="card-header">Critères de recherche</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="s-utilisateur-id" class="form-label">Utilisateur</label>
                <select name="s[utilisateur_id]" id="s-utilisateur-id" class="form-select form-select-sm select2"
                    onchange="this.form.submit()">
                    <option value="">Tous</option>
                    @foreach ($utilisateurs as $utilisateurId => $utilisateurNom)
                        <option value="{{ $utilisateurId }}" @selected(($search['utilisateur_id'] ?? '') == $utilisateurId)>{{ $utilisateurNom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="s-imprimante-id" class="form-label">Imprimante</label>
                <select name="s[imprimante_id]" id="s-imprimante-id" class="form-select form-select-sm select2"
                    onchange="this.form.submit()">
                    <option value="">Toutes</option>
                    @foreach ($imprimantes as $imprimanteId => $imprimanteNom)
                        <option value="{{ $imprimanteId }}" @selected(($search['imprimante_id'] ?? '') == $imprimanteId)>{{ $imprimanteNom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="s-processeur-id" class="form-label">Processeur</label>
                <select name="s[processeur_id]" id="s-processeur-id" class="form-select form-select-sm select2"
                    onchange="this.form.submit()">
                    <option value="">Tous</option>
                    @foreach ($processeurs as $processeurId => $processeurNom)
                        <option value="{{ $processeurId }}" @selected(($search['processeur_id'] ?? '') == $processeurId)>{{ $processeurNom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="s-service-id" class="form-label">Service</label>
                <select name="s[service_id]" id="s-service-id" class="form-select form-select-sm select2"
                    onchange="this.form.submit()">
                    <option value="">Tous</option>
                    @foreach ($services as $serviceId => $serviceNom)
                        <option value="{{ $serviceId }}" @selected(($search['service_id'] ?? '') == $serviceId)>{{ $serviceNom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="s-client-logiciel-id" class="form-label">Logiciel</label>
                <select name="s[client_logiciel_id]" id="s-client-logiciel-id"
                    class="form-select form-select-sm select2" onchange="this.form.submit()">
                    <option value="">Tous</option>
                    @foreach ($clientsLogiciels as $licenceId => $licenceNom)
                        <option value="{{ $licenceId }}" @selected(($search['client_logiciel_id'] ?? '') == $licenceId)>{{ $licenceNom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="s-os-id" class="form-label">Système d’exploitation</label>
                <select name="s[os_id]" id="s-os-id" class="form-select form-select-sm select2"
                    onchange="this.form.submit()">
                    <option value="">Tous</option>
                    @foreach ($systemesExploitation as $osId => $osLibelle)
                        <option value="{{ $osId }}" @selected(($search['os_id'] ?? '') == $osId)>{{ $osLibelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 d-flex align-items-center">
                <div class="form-check me-auto">
                    <input type="checkbox" name="s[actif]" id="s-actif" value="1" class="form-check-input"
                        @checked(! empty($search['actif']))>
                    <label for="s-actif" class="form-check-label">Postes actifs uniquement</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-light fa-magnifying-glass"></i> Rechercher
                </button>
            </div>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover mb-0 with-sortable-columns">
        <thead>
            <tr class="text-nowrap">
                <th scope="col" data-sortable-column="client_raison_sociale">Client</th>
                <th scope="col" data-sortable-column="nom">Nom du poste</th>
                <th scope="col" data-sortable-column="marque_libelle">Modèle</th>
                <th scope="col" data-sortable-column="type_poste_libelle">Type</th>
                <th scope="col" data-sortable-column="service_nom">Service</th>
                <th scope="col" class="text-center">Actif</th>
            </tr>
        </thead>
        <tbody class="align-middle">
            @forelse ($postes as $poste)
                <tr @class(['text-body-secondary' => ! $poste->actif])>
                    <td><span class="listing-card__name" title="{{ $poste->client_raison_sociale }}">{{ $poste->client_raison_sociale }}</span></td>
                    <td>
                        <a href="{!! route('admin.clients.postes.edit', [$poste->client_id, $poste]) !!}" class="table-title listing-card__name" title="{{ $poste->nom ?: 'Poste n° '.$poste->id }}">
                            {{ $poste->nom ?: 'Poste n° '.$poste->id }}
                        </a>
                    </td>
                    <td>{{ trim($poste->marque_libelle.' '.$poste->modele_poste_modele) }}</td>
                    <td>{{ $poste->type_poste_libelle }}</td>
                    <td>{{ $poste->service_nom }}</td>
                    <td class="text-center">
                        @if ($poste->actif)
                            <i class="fa-light fa-check text-success" title="Poste actif"></i>
                            <span class="visually-hidden">Actif</span>
                        @else
                            <i class="fa-light fa-box-archive text-body-secondary" title="Poste archivé"></i>
                            <span class="visually-hidden">Archivé</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-body-secondary">
                        Aucun poste ne correspond à la recherche.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->
