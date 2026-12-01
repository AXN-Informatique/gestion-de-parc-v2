{{--
    Liste d'un paramètre simple, réordonnable par glisser-déposer (option
    « sortable » du thème sb-admin-parameter-modal du générateur de CRUD AXN).

    La poignée est un bouton : elle se déplace aussi au clavier (flèches haut et
    bas). Chaque enregistrement de l'ordre est confirmé par un toast ; en cas
    d'échec, l'ordre précédent est rétabli.
--}}
<div class="table-responsive">
    <table class="table table-hover mb-0">
        <thead>
            <tr class="text-nowrap">
                <th scope="col">Libellé</th>
                <th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
        </thead>
        <tbody id="parametre-simple-sortable-list" class="align-middle">
            @forelse ($elements as $element)
                <tr class="{{ $triable ? 'sortable-item' : '' }}" data-id="{{ $element->id }}">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if ($triable)
                                <button type="button" class="btn btn-link p-1 d-inline-flex align-items-center text-body-secondary sortable-handle"
                                    aria-label="Déplacer « {{ $element->libelle }} » (flèches haut et bas)"
                                    title="Glisser pour déplacer, ou flèches haut et bas">
                                    <i class="fa-light fa-grip-vertical fa-fw" aria-hidden="true"></i>
                                </button>
                            @endif
                            <span class="listing-card__name" title="{{ $element->libelle }}">{!! highlight_search($element->libelle, $search) !!}</span>
                        </div>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <x-btn-edit :hide-text="true"
                                :title="'Modifier '.e($element->libelle)"
                                data-bs-toggle="modal"
                                data-bs-target="#parametre-simple-modal-edit-{{ $element->id }}" />
                            <x-btn-archive :hide-text="true"
                                :url="route('admin.parameters.referentiel.parametres-simples.archive', [$parametre, $element->id])"
                                :form-id="'parametre-simple-'.$element->id"
                                :title="'Archiver '.e($element->libelle)"
                                :confirm="'Archiver l’élément « '.e($element->libelle).' » ? Il ne sera plus proposé à la saisie.'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-body-secondary">Aucun élément.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div><!-- .table-responsive -->

@if ($triable)
    @push('onload')
        (function () {
            const liste = document.getElementById('parametre-simple-sortable-list');
            const url = @json(route('admin.parameters.referentiel.parametres-simples.sort', $parametre));
            let ordreAvantModification = null;
            let enregistrementDiffere = null;

            // Même rendu que les messages flash du notifier (toast SweetAlert2).
            const toast = (succes, message) => Swal.mixin({
                toast: true,
                position: 'top',
                width: '35em',
                timer: succes ? 2500 : 10000,
                timerProgressBar: true,
                showConfirmButton: false,
                showCloseButton: true,
                buttonsStyling: false,
                customClass: {
                    closeButton: 'align-self-start',
                    timerProgressBar: succes ? 'bg-success' : 'bg-danger',
                    htmlContainer: succes ? 'text-success' : 'text-danger',
                },
            }).fire({ icon: succes ? 'success' : 'error', text: message });

            const sortable = Sortable.create(liste, {
                handle: '.sortable-handle',
                draggable: '.sortable-item',
                ghostClass: 'table-active',
                animation: 150,
                onStart: () => {
                    ordreAvantModification ??= sortable.toArray();
                },
                onEnd: (event) => {
                    if (event.oldIndex !== event.newIndex) {
                        enregistrer();
                    } else {
                        ordreAvantModification = null;
                    }
                },
            });

            function enregistrer() {
                const precedent = ordreAvantModification;
                ordreAvantModification = null;

                fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ sort: sortable.toArray() }),
                })
                    .then((reponse) => {
                        if (! reponse.ok) {
                            throw reponse.status;
                        }

                        toast(true, 'Ordre enregistré.');
                    })
                    .catch((statut) => {
                        if (precedent !== null) {
                            sortable.sort(precedent, true);
                        }

                        toast(false, statut === 419
                            ? 'Votre session a expiré : l’ordre n’a pas été enregistré. Rechargez la page puis recommencez.'
                            : 'L’ordre n’a pas été enregistré, l’ordre précédent a été rétabli. Réessayez ou rechargez la page.');
                    });
            }

            // Déplacement au clavier : une série de flèches donne un seul
            // enregistrement, une fois la série terminée.
            liste.addEventListener('keydown', (event) => {
                const poignee = event.target.closest('.sortable-handle');

                if (poignee === null || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) {
                    return;
                }

                event.preventDefault();

                const ligne = poignee.closest('tr');
                const voisine = event.key === 'ArrowUp' ? ligne.previousElementSibling : ligne.nextElementSibling;

                if (voisine === null) {
                    return;
                }

                ordreAvantModification ??= sortable.toArray();
                event.key === 'ArrowUp' ? voisine.before(ligne) : voisine.after(ligne);
                poignee.focus();

                clearTimeout(enregistrementDiffere);
                enregistrementDiffere = setTimeout(enregistrer, 600);
            });
        })();
    @endpush
@endif
