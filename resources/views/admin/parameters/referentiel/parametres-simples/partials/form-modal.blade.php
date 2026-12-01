@php($modalKey = $element->exists ? 'edit-'.$element->id : 'create')

<x-form-modal
    class="fade"
    :id="'parametre-simple-modal-'.$modalKey"
    :title="$element->exists ? 'Modifier : '.$element->libelle : 'Ajouter : '.$parametre->libelle()"
    :action="$element->exists
        ? route('admin.parameters.referentiel.parametres-simples.update', [$parametre, $element->id])
        : route('admin.parameters.referentiel.parametres-simples.store', $parametre)"
    :method="$element->exists ? 'PUT' : 'POST'"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.parameters.referentiel.parametres-simples.partials.form', [
        'element' => $element,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
