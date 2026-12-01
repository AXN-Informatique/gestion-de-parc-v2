@php($modalKey = $processeur->exists ? 'edit-'.$processeur->id : 'create')

<x-form-modal
    class="fade"
    :id="'referentiel-processeurs-modal-'.$modalKey"
    :title="$processeur->exists ? 'Modifier : '.$processeur->nom : 'Ajouter un processeur'"
    :action="$processeur->exists
        ? route('admin.parameters.referentiel.processeurs.update', $processeur)
        : route('admin.parameters.referentiel.processeurs.store')"
    :method="$processeur->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.parameters.referentiel.processeurs.partials.form', [
        'processeur' => $processeur,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
