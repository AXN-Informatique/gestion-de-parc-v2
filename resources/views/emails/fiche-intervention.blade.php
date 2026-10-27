{{-- Corps du mail d'envoi d'une fiche d'intervention (legacy `clt_tache_mail.php`).

     Le texte lui-même est saisi par l'intervenant dans le formulaire d'envoi,
     pré-rempli par le réglage « Message du mail d'envoi de la fiche
     d'intervention » (Paramètres › Gestion de parc, ex-table `parametres` du
     legacy). Cette vue n'apporte que l'habillage et la mention de la pièce
     jointe. --}}
<x-mail::message>

@nltobr($message)

{!! trans('email.cordially') !!}

<x-mail::footer>
La fiche d’intervention est jointe à ce message au format PDF ({{ $nomPdf }}).
</x-mail::footer>

</x-mail::message>
