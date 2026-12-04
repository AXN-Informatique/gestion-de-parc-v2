{{--
    Mot de passe extranet en lecture (onglet « Accès extranet » de la fiche).
    Paramètres : $id (identifiant HTML de la valeur), $valeur (mot de passe déchiffré ou null).

    Présenté comme les autres valeurs de la liste (texte, pas un champ) : masqué
    par défaut, révélé par [data-secret-toggle] (resources/js/admin/setup/secret-toggle.js).

    Sans la permission `view client passwords`, la valeur n'atteint jamais le
    HTML (même masquée, un data-attribute resterait lisible depuis l'inspecteur
    du navigateur) : on indique seulement qu'elle est définie.
--}}
@if (blank($valeur))
    —
@elseif (auth()->user()?->can('view client passwords'))
    <span class="fv-secret">
        <span id="{{ $id }}" class="fv-secret__value" data-secret-value="{{ $valeur }}">••••••••</span>
        <button type="button" class="btn btn-sm" data-secret-toggle="#{{ $id }}"
            aria-pressed="false" aria-label="Afficher le mot de passe">
            <i class="fa-light fa-eye" aria-hidden="true"></i>
        </button>
        <x-btn-copy :string="$valeur" hide-text sm title="Copier le mot de passe" />
    </span>
@else
    <span class="text-body-secondary" title="Permission « voir les mots de passe extranet » requise">Défini, masqué</span>
@endif
