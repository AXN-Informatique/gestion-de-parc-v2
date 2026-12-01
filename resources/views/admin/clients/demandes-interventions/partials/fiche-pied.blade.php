{{-- Pied de la fiche d'intervention : coordonnées de la société (AppSettings). --}}
<div class="pied">
    {{ settings('raison_sociale') ?: config('app.name') }}
    @if (settings('adresse'))
        — {{ settings('adresse') }} {{ settings('code_postal') }} {{ settings('ville') }}
    @endif
    @if (settings('telephone'))
        — {{ settings('telephone') }}
    @endif
    @if (settings('email'))
        — {{ settings('email') }}
    @endif
</div>
