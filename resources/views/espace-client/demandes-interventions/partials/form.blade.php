{{--
    Demande d'intervention du portail client (legacy `clt_tache.php`), dupliquée de `admin.clients.demandes-interventions.partials.form`.
    Absents de la saisie et de EspaceClient\DemandeInterventionRequest (ignorés sur POST forgé) : `etat_id` (AXN, lecture seule),
    `demandeur_axn`, `validee_par_administrateur` (actions `valider`/`refuser`), `numero_ticket_client` et temps total (calculés).
    Variables : `$client`, `$demande`, `$elements`, `$services`, `$niveauxProbleme`.
--}}
@php
    // Type d'élément actuellement sélectionné : valeur repostée en priorité,
    // sinon celle de la demande. Chaîne vide = « parc général » (aucun élément).
    $typeSelectionne = old('elementable_type', $demande->elementable_type) ?? '';

    // Case « valider immédiatement » : réservée à l'administrateur d'un client complexe. Déduite du client et de la session,
    // comme dans DemandesInterventionsController::validationInitiale() qui reste seul juge à l'enregistrement.
    $peutValiderALaCreation = $client->est_complexe === true
        && session('espace_client.est_administrateur') === true;

    // Date pré-remplie à aujourd'hui sur une nouvelle demande (comme le legacy), modifiable et obligatoire.
    $dateDemande = old('date_demande', $demande->date_demande?->format('Y-m-d') ?: now()->toDateString());
@endphp

<div class="card">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">Votre demande</h2>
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
            <div class="col-md-2">
                <div class="mb-3">
                    <label class="form-label">N° de ticket</label>
                    <input type="text" class="form-control-plaintext"
                        value="{{ $demande->numero_ticket_client ?: 'attribué à l’enregistrement' }}" readonly />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-2">
                <div class="mb-3">
                    <label class="form-label">État</label>
                    <input type="text" class="form-control-plaintext"
                        value="{{ $demande->etat?->libelle ?: 'Non traitée' }}" readonly />
                    <div class="form-text">Suivi assuré par AXN.</div>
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
                        value="{{ $dateDemande }}" class="form-control" />
                </div>
            </div><!-- .col-* -->
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="objet" class="form-label">Niveau du problème</label>
                    <select name="objet" id="objet" class="form-select">
                        <option value="">—</option>
                        @foreach ($niveauxProbleme as $niveau)
                            <option value="{{ $niveau }}" @selected(old('objet', $demande->objet) === $niveau)>
                                {{ $niveau }}
                            </option>
                        @endforeach
                    </select>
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

                    {{-- Un select par type, un seul actif : les selects masqués sont `disabled`, donc non soumis (radios legacy `type_materiel_1..4`). --}}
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
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="numero_affaire" class="form-label">N° d’affaire</label>
                    <input type="text" name="numero_affaire" id="numero_affaire" maxlength="100"
                        value="{{ old('numero_affaire', $demande->numero_affaire) }}" class="form-control" />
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

        {{-- Validation immédiate : administrateur d'un client « complexe » seulement. Case hors FormRequest, lue par
             DemandesInterventionsController::validationInitiale() ; ignorée pour un utilisateur simple. --}}
        @if (!$demande->exists && $peutValiderALaCreation)
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3 form-check form-switch">
                        <input type="checkbox" name="valider" id="valider" value="1" class="form-check-input"
                            @checked(old('valider')) />
                        <label for="valider" class="form-check-label">
                            Valider immédiatement cette demande
                        </label>
                        <div class="form-text">
                            Sans cette case, la demande partira « non lue » et devra être validée depuis sa fiche.
                        </div>
                    </div>
                </div><!-- .col-* -->
            </div><!-- .row -->
        @endif
    </div><!-- .card-body -->
</div><!-- .card -->

<div class="card mt-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div class="btn-group me-auto" role="group">
            <x-btn-save />
            <x-btn-back-list :url="route('espace-client.demandes-interventions.list', session('espace-client-demandes-interventions-qs', []))" />
        </div>
        <div class="text-body-secondary">{!! trans('misc.info_required_fields') !!} <x-required-field-marker /></div>
    </div><!-- .card-body -->
</div><!-- .card -->

@push('scripts')
    <script>
        // Bascule des listes d'éléments selon le type de matériel (JS natif : pas de jQuery/Select2 dans le portail).
        // Le select masqué est aussi désactivé : un seul `elementable_id` part avec le formulaire.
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
