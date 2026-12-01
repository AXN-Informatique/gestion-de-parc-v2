@php($modalKey = $logiciel->exists ? 'edit-'.$logiciel->id : 'create')

<x-form-modal
    class="fade"
    :id="'referentiel-logiciels-modal-'.$modalKey"
    :title="$logiciel->exists ? 'Modifier : '.$logiciel->nom : 'Ajouter un logiciel'"
    :action="$logiciel->exists
        ? route('admin.parameters.referentiel.logiciels.update', $logiciel)
        : route('admin.parameters.referentiel.logiciels.store')"
    :method="$logiciel->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.parameters.referentiel.logiciels.partials.form', [
        'logiciel' => $logiciel,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
