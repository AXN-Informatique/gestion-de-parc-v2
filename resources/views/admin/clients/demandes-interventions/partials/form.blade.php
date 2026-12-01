@php
    // Type d'élément actuellement sélectionné : valeur repostée en priorité,
    // sinon celle de la demande. Chaîne vide = « parc général » (aucun élément),
    // ce qui est le cas majoritaire côté legacy.
    $typeSelectionne = old('elementable_type', $demande->elementable_type) ?? '';
@endphp

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Identification</h2>
                <span class="card-meta">Titre, dates et niveau du problème</span>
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
                            <span class="form-label d-block">N° de ticket client</span>
                            <div class="form-control-plaintext">
                                {{ $demande->numero_ticket_client ?: 'attribué à l’enregistrement' }}
                            </div>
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
            </div><!-- .card-body -->
        </div><!-- .card -->

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Matériel et lieu</h2>
                <span class="card-meta">Élément concerné et localisation de l’intervention</span>
            </div>
            <div class="card-body">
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
                                <select name="elementable_id"
                                    data-element-select="{{ $type }}"
                                    @disabled($typeSelectionne !== $type)
                                    @class(['form-select mb-2', 'd-none' => $typeSelectionne !== $type])>
                                    <option value="">—</option>
                                    @foreach ($element['options'] as $elementId => $elementLibelle)
                                        <option value="{{ $elementId }}"
                                            @selected($typeSelectionne === $type && old('elementable_id', $demande->elementable_id) == $elementId)>
                                            {{ $elementLibelle }}
                                        </option>
                                    @endforeach
                                </select>
                            @endforeach

                            <div data-element-placeholder
                                @class(['form-text', 'd-none' => $typeSelectionne !== ''])>
                                La demande porte sur le parc en général.
                            </div>
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->

                <div class="row">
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
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="numero_affaire" class="form-label">N° d’affaire</label>
                            <input type="text" name="numero_affaire" id="numero_affaire" maxlength="100"
                                value="{{ old('numero_affaire', $demande->numero_affaire) }}" class="form-control" />
                        </div>
                    </div><!-- .col-* -->
                </div><!-- .row -->
            </div><!-- .card-body -->
        </div><!-- .card -->

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Demandeur</h2>
                <span class="card-meta">Personne à l’origine de la demande</span>
            </div>
            <div class="card-body">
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
            </div><!-- .card-body -->
        </div><!-- .card -->

        <div class="card mb-3">
            <div class="card-header card-section-header">
                <h2 class="card-title h5 mb-0">Description</h2>
                <span class="card-meta">Détail de la demande, tel que formulé par le client</span>
            </div>
            <div class="card-body">
                <div class="mb-0">
                    <label for="description" class="visually-hidden">Description</label>
                    <textarea name="description" id="description" rows="8" class="form-control">{{ old('description', $demande->description) }}</textarea>
                </div>
            </div><!-- .card-body -->
        </div><!-- .card -->
    </div><!-- .col-xl-8 -->

    <div class="col-xl-4">
        <div class="sticky-identity">
            <div class="card mb-3">
                <div class="card-header card-section-header">
                    <h2 class="card-title h5 mb-0">Validation client</h2>
                    <span class="card-meta">Lecture seule : renseignée depuis l’extranet client</span>
                </div>
                <div class="card-body">
                    <span class="form-label d-block">Validation</span>
                    @if ($demande->validee_par_administrateur === true)
                        <span class="badge text-bg-success">Validée par l’administrateur client</span>
                    @elseif ($demande->validee_par_administrateur === false)
                        <span class="badge text-bg-danger">Refusée par l’administrateur client</span>
                    @else
                        <span class="badge text-bg-secondary">Non lue</span>
                    @endif
                    <div class="form-text">
                        En lecture seule ici : l’AXN ne modifie jamais cette valeur, comme dans l’application d’origine.
                    </div>

                    @if ($demande->exists)
                        <span class="form-label d-block mt-3">Temps total</span>
                        <div class="form-readonly-value">{{ duree_heures_minutes($demande->duree_totale_minutes) }}</div>
                        <div class="form-text">
                            Somme des comptes-rendus rattachés, recalculée à chaque enregistrement de l’un d’eux.
                        </div>
                    @endif
                </div><!-- .card-body -->
            </div><!-- .card -->
        </div><!-- .sticky-identity -->
    </div><!-- .col-xl-4 -->
</div><!-- .row -->

<div class="form-savebar mt-3">
    <div class="btn-group me-auto" role="group">
        <x-btn-save />
        <x-btn-back-list :url="route('admin.clients.demandes-interventions.list', array_merge(['client' => $client], session('demandes-interventions-qs', [])))" />
    </div>
    <div class="small text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
</div>

@push('scripts')
    <script>
        // Bascule des listes d'éléments selon le type de matériel choisi.
        // JavaScript natif : le projet proscrit jQuery et Select2 dans les
        // nouvelles vues. La liste masquée est aussi désactivée, pour qu'elle
        // ne soit pas soumise — un seul `elementable_id` part avec le formulaire.
        // Les listes sont des Virtual Select (setup/virtual-select.js) : leur
        // API disable()/enable()/reset() remplace celle du <select> natif.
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

                    if (typeof select.disable === 'function') {
                        actif ? select.enable() : select.disable();
                    } else {
                        select.disabled = !actif;
                    }

                    select.classList.toggle('d-none', !actif);

                    if (!actif) {
                        typeof select.reset === 'function' ? select.reset() : (select.value = '');
                    }
                });

                if (placeholder) {
                    placeholder.classList.toggle('d-none', type !== '');
                }
            }

            typeSelect.addEventListener('change', appliquerType);
            appliquerType();
        });
    </script>
@endpush
