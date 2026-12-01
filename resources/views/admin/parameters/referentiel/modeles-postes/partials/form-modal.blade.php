@php($modalKey = $modelePoste->exists ? 'edit-'.$modelePoste->id : 'create')

<x-form-modal
    class="fade"
    :id="'referentiel-modeles-postes-modal-'.$modalKey"
    :title="$modelePoste->exists ? 'Modifier : '.$modelePoste->libelleComplet() : 'Ajouter un modèle de poste'"
    :action="$modelePoste->exists
        ? route('admin.parameters.referentiel.modeles-postes.update', $modelePoste)
        : route('admin.parameters.referentiel.modeles-postes.store')"
    :method="$modelePoste->exists ? 'PUT' : 'POST'"
    size="lg"
    novalidate
>
    {{-- Permet de rouvrir la bonne modale après une erreur de validation. --}}
    <input type="hidden" name="_modal" value="{{ $modalKey }}" />

    @include('admin.parameters.referentiel.modeles-postes.partials.form', [
        'modelePoste' => $modelePoste,
        'formKey' => $modalKey,
        'useOld' => $useOld,
    ])
</x-form-modal>
