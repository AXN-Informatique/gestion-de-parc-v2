@php($modalKey = $site->exists ? 'edit-'.$site->id : 'create')

<x-form-modal
    class="fade"
    :id="'clients-sites-modal-'.$modalKey"
    :title="$site->exists ? 'Modifier : '.$site->nom : 'Ajouter un site'"
    :action="$site->exists
        ? route('admin.clients.sites.update', [$client, $site])
        : route('admin.clients.sites.store', $client)"
    :method="$site->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.clients.sites.partials.form', [
        'client' => $client,
        'site' => $site,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
