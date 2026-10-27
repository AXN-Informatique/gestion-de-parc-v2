@php($modalKey = $liste->exists ? 'edit-'.$liste->id : 'create')

<x-form-modal
    :id="'referentiel-listes-modal-'.$modalKey"
    :title="$liste->exists ? 'Modifier : '.$liste->libelle : 'Ajouter un élément de liste'"
    :action="$liste->exists
        ? route('admin.parameters.referentiel.listes.update', $liste)
        : route('admin.parameters.referentiel.listes.store')"
    :method="$liste->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.parameters.referentiel.listes.partials.form', [
        'liste' => $liste,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
