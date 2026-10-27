@php
    // Type d'élément actuellement sélectionné : valeur repostée en priorité,
    // sinon celle de la demande. Chaîne vide = « parc général » (aucun élément),
    // ce qui est le cas majoritaire côté legacy.
    $typeSelectionne = old('elementable_type', $demande->elementable_type) ?? '';
@endphp

<div class="card card-outline card-primary">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Demande</h2>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label for="titre" class="form-label">Titre</label>
                    <input type="text" name="titre" id="titre" maxlength="205"
                        value="{{ old('titre', $demande->titre) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label">N° de ticket client</label>
                    <input type="text" class="form-control-plaintext"
                        value="{{ $demande->numero_ticket_client ?: 'attribué à l’enregistrement' }}" readonly />
                    <div class="form-text">Numérotation automatique, propre à ce client.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="date_demande" class="form-label">
                        Date de demande <x-required-field-marker />
                    </label>
                    <input type="date" name="date_demande" id="date_demande" required
                        value="{{ old('date_demande', $demande->date_demande?->format('Y-m-d')) }}"
                        class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="objet" class="form-label">Niveau du problème</label>
                    <select name="objet" id="objet" class="form-select">
                        <option value="">—</option>
                        @foreach (['Mineur', 'Majeur', 'Bloquant', 'Préventif'] as $niveau)
                            <option value="{{ $niveau }}" @selected(old('objet', $demande->objet) === $niveau)>
                                {{ $niveau }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="etat_id" class="form-label">État</label>
                    <select name="etat_id" id="etat_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($etats as $etatId => $etatLibelle)
                            <option value="{{ $etatId }}" @selected(old('etat_id', $demande->etat_id) == $etatId)>
                                {{ $etatLibelle }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Piloté par AXN, comme dans l’application d’origine.</div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="elementable_type" class="form-label">Matériel concerné</label>
                    <select name="elementable_type" id="elementable_type" class="form-select"
                        data-element-type-select>
                        <option value="">Parc général (aucun matériel précis)</option>
                        @foreach ($elements as $type => $element)
                            <option value="{{ $type }}" @selected($typeSelectionne === $type)>
                                {{ $element['libelle'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
            <div class="col-md-8">
                <div class="mb-3">
                    <label class="form-label">Élément</label>

                    {{-- Un select par type, dont un seul est actif à la fois : les
                         selects masqués sont `disabled`, donc non soumis. C'est la
                         traduction directe des boutons radio du legacy
                         (`type_materiel_1..4`), qui activaient/désactivaient les
                         quatre listes déroulantes de la même façon. --}}
                    @foreach ($elements as $type => $element)
                        <select name="elementable_id" class="form-select mb-2"
                            data-element-select="{{ $type }}"
                            @disabled($typeSelectionne !== $type)
                            @style(['display: none' => $typeSelectionne !== $type])>
                            <option value="">—</option>
                            @foreach ($element['options'] as $elementId => $elementLibelle)
                                <option value="{{ $elementId }}"
                                    @selected($typeSelectionne === $type && old('elementable_id', $demande->elementable_id) == $elementId)>
                                    {{ $elementLibelle }}
                                </option>
                            @endforeach
                        </select>
                    @endforeach

                    <div class="form-text" data-element-placeholder
                        @style(['display: none' => $typeSelectionne !== ''])>
                        La demande porte sur le parc en général.
                    </div>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="nom_demandeur" class="form-label">Demandeur</label>
                    <input type="text" name="nom_demandeur" id="nom_demandeur" maxlength="50"
                        value="{{ old('nom_demandeur', $demande->nom_demandeur) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="demandeur_axn" class="form-label">Demandeur AXN</label>
                    <input type="text" name="demandeur_axn" id="demandeur_axn" maxlength="250"
                        value="{{ old('demandeur_axn', $demande->demandeur_axn) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="service_id" class="form-label">Service</label>
                    <select name="service_id" id="service_id" class="form-select">
                        <option value="">—</option>
                        @foreach ($services as $serviceId => $serviceNom)
                            <option value="{{ $serviceId }}"
                                @selected(old('service_id', $demande->service_id) == $serviceId)>
                                {{ $serviceNom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="numero_affaire" class="form-label">N° d’affaire</label>
                    <input type="text" name="numero_affaire" id="numero_affaire" maxlength="100"
                        value="{{ old('numero_affaire', $demande->numero_affaire) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="lieu_intervention" class="form-label">Lieu d’intervention</label>
                    <input type="text" name="lieu_intervention" id="lieu_intervention" maxlength="250"
                        value="{{ old('lieu_intervention', $demande->lieu_intervention) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="site_geographique" class="form-label">Site géographique</label>
                    <input type="text" name="site_geographique" id="site_geographique" maxlength="250"
                        value="{{ old('site_geographique', $demande->site_geographique) }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-12">
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" rows="8" class="form-control">{{ old('description', $demande->description) }}</textarea>
                </div>
            </div><!-- .col-* -->
        </div><!-- .row -->

        <div class="row">
            <div class="col-md-6">
                <div class="mb-3">
                    <label class="form-label d-block">Validation</label>
                    <p class="form-control-plaintext">
                        @if ($demande->validee_par_administrateur === true)
                            <span class="badge text-bg-success">Validée par l’administrateur client</span>
                        @elseif ($demande->validee_par_administrateur === false)
                            <span class="badge text-bg-danger">Refusée par l’administrateur client</span>
                        @else
                            <span class="badge text-bg-secondary">Non lue</span>
                        @endif
                    </p>
                    <div class="form-text">
                        Renseignée depuis l’extranet client, en lecture seule ici — l’AXN ne modifie jamais
                        cette valeur, comme dans l’application d’origine.
                    </div>
                </div>
            </div><!-- .col-* -->
            @if ($demande->exists)
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Temps total</label>
                        <input type="text" class="form-control-plaintext"
                            value="{{ duree_heures_minutes($demande->duree_totale_minutes) }}" readonly />
                        <div class="form-text">
                            Somme des comptes-rendus rattachés, recalculée à chaque enregistrement de l’un d’eux.
                        </div>
                    </div>
                </div><!-- .col-* -->
            @endif
        </div><!-- .row -->
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('admin.clients.demandes-interventions.list', array_merge(['client' => $client], session('demandes-interventions-qs', [])))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->

@push('scripts')
    <script>
        // Bascule des listes d'éléments selon le type de matériel choisi.
        // JavaScript natif : le projet proscrit jQuery et Select2 dans les
        // nouvelles vues. Le select masqué est aussi désactivé, pour qu'il ne
        // soit pas soumis — un seul `elementable_id` part avec le formulaire.
        document.addEventListener('DOMContentLoaded', function () {
            const typeSelect = document.querySelector('[data-element-type-select]');

            if (!typeSelect) {
                return;
            }

            const elementSelects = document.querySelectorAll('[data-element-select]');
            const placeholder = document.querySelector('[data-element-placeholder]');

            function appliquerType() {
                const type = typeSelect.value;

                elementSelects.forEach(function (select) {
                    const actif = select.dataset.elementSelect === type;

                    select.disabled = !actif;
                    select.style.display = actif ? '' : 'none';

                    if (!actif) {
                        select.value = '';
                    }
                });

                if (placeholder) {
                    placeholder.style.display = type === '' ? '' : 'none';
                }
            }

            typeSelect.addEventListener('change', appliquerType);
            appliquerType();
        });
    </script>
@endpush
