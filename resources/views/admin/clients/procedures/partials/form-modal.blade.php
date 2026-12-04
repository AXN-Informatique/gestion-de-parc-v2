<x-form-modal
    class="fade"
    id="procedures-modal-create"
    title="Ajouter une procédure"
    :action="route('admin.clients.procedures.store', $client)"
    method="POST"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="create" />

    @include('admin.clients.procedures.partials.form', [
        'client' => $client,
        'procedure' => $procedure,
        'formKey' => 'create',
        'useOld' => $useOld,
    ])
</x-form-modal>
