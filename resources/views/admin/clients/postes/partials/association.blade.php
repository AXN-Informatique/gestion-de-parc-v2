{{--
    Bloc d'association d'un catalogue au poste : reprend le principe des popups
    du legacy (catalogue + cases à cocher), en un bloc de la fiche poste.

    Attend : $titre, $icone, $action, $items (id => libellé), $selectionnes (ids),
    $identifiant (préfixe des id HTML), et éventuellement $description et
    $messageVide.
--}}
<div class="card card-outline card-primary mt-3">
    <div class="card-header">
        <h2 class="card-title h5 mb-0">
            <i class="fa-light fa-{{ $icone }}"></i> {{ $titre }}
            <span class="badge text-bg-secondary">{{ count($selectionnes) }}</span>
        </h2>
    </div>
    <div class="card-body">
        @isset ($description)
            <p class="text-body-secondary">{{ $description }}</p>
        @endisset

        @if (count($items) === 0)
            <p class="text-body-secondary mb-0">{{ $messageVide ?? 'Aucun élément disponible.' }}</p>
        @else
            <form action="{{ $action }}" method="POST" accept-charset="UTF-8" novalidate>
                @csrf
                @method('PUT')

                <div class="row">
                    @foreach ($items as $itemId => $itemLibelle)
                        <div class="col-md-4">
                            <div class="form-check">
                                <input type="checkbox" name="ids[]" value="{{ $itemId }}"
                                    id="{{ $identifiant }}-{{ $itemId }}" class="form-check-input"
                                    @checked(in_array($itemId, $selectionnes)) />
                                <label for="{{ $identifiant }}-{{ $itemId }}" class="form-check-label">
                                    {{ $itemLibelle }}
                                </label>
                            </div>
                        </div><!-- .col-* -->
                    @endforeach
                </div><!-- .row -->

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-light fa-floppy-disk"></i> Enregistrer
                    </button>
                </div>
            </form>
        @endif
    </div><!-- .card-body -->
</div><!-- .card -->
