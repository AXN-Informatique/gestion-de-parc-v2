@php($modalKey = $imprimante->exists ? 'edit-'.$imprimante->id : 'create')

<x-form-modal
    class="fade"
    :id="'clients-imprimantes-modal-'.$modalKey"
    :title="$imprimante->exists ? 'Modifier : '.$imprimante->nom : 'Ajouter une imprimante'"
    :action="$imprimante->exists
        ? route('admin.clients.imprimantes.update', [$client, $imprimante])
        : route('admin.clients.imprimantes.store', $client)"
    :method="$imprimante->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.clients.imprimantes.partials.form', [
        'client' => $client,
        'imprimante' => $imprimante,
        'sites' => $sites,
        'modelesImprimantes' => $modelesImprimantes,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
