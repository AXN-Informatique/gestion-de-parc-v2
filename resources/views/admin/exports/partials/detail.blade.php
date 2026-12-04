@php
    $cle = $entree['cle'];
@endphp
<tr class="ex-row-detail" id="ex-detail-{{ $cle }}">
    <td colspan="5">
        <div class="ex-collapse" inert>
        <div class="ex-collapse-inner">
        <div class="ex-detail" role="region" aria-label="Détail : {{ $entree['titre'] }}">
            @if ($entree['type'] === 'client')
                <form id="ex-form-heures-client" novalidate>
            @endif
            <div class="ex-detail-top">
                <div>
                    <h3>Description</h3>
                    <p class="ex-desc">{{ $entree['description'] }}</p>
                    @if ($entree['type'] === 'client')
                        @include('admin.exports.partials.criteres-heures-client')
                    @else
                    <ul class="ex-params" aria-label="Paramètres">
                        @foreach ($entree['parametres'] as [$libelle, $texte])
                            <li>
                                <strong>{{ $libelle === 'Aucun' ? 'Paramètres : aucun.' : $libelle.' :' }}</strong>
                                <span>{{ $texte }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @endif
                </div>
                <div>
                    <h3>Récapitulatif</h3>
                    <div class="ex-recap {{ $entree['avertissement'] !== null ? 'is-heavy' : '' }}" data-recap="{{ $cle }}"
                        data-recap-modele="{{ $entree['recap'] }}" data-fichier-modele="{{ $entree['fichier'] }}"
                        aria-live="polite">
                        <i class="fa-light fa-file-excel" aria-hidden="true"></i>
                        <div>
                            <p class="ex-recap-texte">
                                @if ($entree['type'] === 'direct')
                                    Vous allez exporter <strong>{{ $entree['recap'] }}</strong>.
                                @endif
                            </p>
                            <span class="ex-recap-fichier">{{ $entree['type'] === 'direct' ? $entree['fichier'] : '' }}</span>
                            @if ($entree['avertissement'] !== null)
                                <p class="ex-heavy">
                                    <i class="fa-light fa-hourglass-half" aria-hidden="true"></i>
                                    <span>{{ $entree['avertissement'] }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                    @if ($entree['type'] === 'client')
                        <div class="ex-valider">
                            <button type="submit" class="btn btn-primary" id="ex-panneau-valider" aria-describedby="ex-raison-heures-client">
                                <i class="fa-light fa-arrow-down-to-line" aria-hidden="true"></i> Exporter
                            </button>
                            <span class="ex-raison" id="ex-raison-heures-client">Choisissez un client pour activer l’export.</span>
                        </div>
                    @endif
                </div>
            </div>
            @if ($entree['type'] === 'client')
                </form>
            @endif
            <div class="ex-detail-file">
                <h3>Contenu du fichier</h3>
                <p class="ex-faits">{{ $entree['faits'] }}</p>
                <details class="ex-cols">
                    <summary>Voir les {{ count($entree['colonnes']) }} colonnes du fichier</summary>
                    <ol>
                        @foreach ($entree['colonnes'] as $colonne)
                            <li>{{ $colonne }}</li>
                        @endforeach
                    </ol>
                </details>
            </div>
        </div>
        </div>
        </div>
    </td>
</tr>
