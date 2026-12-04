@php($modalKey = $clientLogiciel->exists ? 'edit-'.$clientLogiciel->id : 'create')

<x-form-modal
    class="fade"
    :id="'clients-logiciels-modal-'.$modalKey"
    :title="$clientLogiciel->exists ? 'Modifier : '.$clientLogiciel->logiciel?->nom : 'Ajouter une licence'"
    :action="$clientLogiciel->exists
        ? route('admin.clients.logiciels.update', [$client, $clientLogiciel])
        : route('admin.clients.logiciels.store', $client)"
    :method="$clientLogiciel->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.clients.logiciels.partials.form', [
        'client' => $client,
        'clientLogiciel' => $clientLogiciel,
        'logiciels' => $logiciels,
        'typesLicence' => $typesLicence,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
