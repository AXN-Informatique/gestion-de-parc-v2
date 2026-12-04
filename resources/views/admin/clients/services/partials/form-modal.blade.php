@php($modalKey = $service->exists ? 'edit-'.$service->id : 'create')

<x-form-modal
    class="fade"
    :id="'clients-services-modal-'.$modalKey"
    :title="$service->exists ? 'Modifier : '.$service->nom : 'Ajouter un service'"
    :action="$service->exists
        ? route('admin.clients.services.update', [$client, $service])
        : route('admin.clients.services.store', $client)"
    :method="$service->exists ? 'PUT' : 'POST'"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.clients.services.partials.form', [
        'client' => $client,
        'service' => $service,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
