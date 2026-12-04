{{--
    Modale d'ajout d'un compte-rendu d'intervention, ouverte par l'événement
    `ouvrir-ajout-compte-rendu`. Coquille Alpine commune :
    components/modale-livewire.blade.php. Champs et libellés de l'ancien écran
    d'ajout ; les listes sont des Tom Select reliés à Livewire
    (components/liste-livewire.blade.php).
--}}
<x-modale-livewire id="ajout-compte-rendu" evenement="ouvrir-ajout-compte-rendu" icone="screwdriver-wrench"
    action="enregistrer" :titre="'Ajouter un compte-rendu — demande n° '.$demande->numero_ticket_client">

    @include('livewire.partials.champs-compte-rendu')

    <div class="alert alert-info mb-0">
        <i class="fa-light fa-circle-info" aria-hidden="true"></i>
        Intervenants et fichiers joints se saisissent sur la fiche du compte-rendu, ouverte après l’enregistrement.
    </div>
</x-modale-livewire>
