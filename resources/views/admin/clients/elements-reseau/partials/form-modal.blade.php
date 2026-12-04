@php($modalKey = $elementReseau->exists ? 'edit-'.$elementReseau->id : 'create')

<x-form-modal
    class="fade"
    :id="'clients-elements-reseau-modal-'.$modalKey"
    :title="$elementReseau->exists ? 'Modifier : '.$elementReseau->libelle : 'Ajouter un élément réseau'"
    :action="$elementReseau->exists
        ? route('admin.clients.elements-reseau.update', [$client, $elementReseau])
        : route('admin.clients.elements-reseau.store', $client)"
    :method="$elementReseau->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.clients.elements-reseau.partials.form', [
        'client' => $client,
        'elementReseau' => $elementReseau,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
