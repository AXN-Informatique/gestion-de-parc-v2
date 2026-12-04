@php
    $cle = $entree['cle'];
@endphp
<tr class="ex-row" data-cle="{{ $cle }}" data-type="{{ $entree['type'] }}">
    <td class="ex-cell-first">
        <div class="ex-name">
            <button type="button" class="ex-toggle" aria-expanded="false" aria-controls="ex-detail-{{ $cle }}"
                aria-label="Détail du fichier : {{ $entree['titre'] }}">
                <i class="fa-light fa-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="ex-icon" aria-hidden="true"><i class="fa-light {{ $entree['icone'] }}"></i></span>
            <div>
                <span class="ex-title-btn"><span class="ex-title" id="ex-n-{{ $cle }}">{{ $entree['titre'] }}</span></span>
                <span class="ex-sub">
                    {{ $entree['sous_titre'] }}
                    @if ($entree['ancien_nom'] !== '')
                        · ex-<q>{{ $entree['ancien_nom'] }}</q>
                    @endif
                </span>
            </div>
        </div>
    </td>
    <td class="ex-scope">{{ $entree['perimetre'] }}</td>
    <td class="ex-col-poids">
        <span class="ex-poids ex-poids--{{ $entree['poids'] }}">
            <span class="ex-dot" aria-hidden="true"></span>
            @if ($entree['poids_detail'] !== null)
                <span>{{ $entree['poids'] === 'lourd' ? 'Lourd' : 'Moyen' }}<small>{{ $entree['poids_detail'] }}</small></span>
            @else
                Rapide
            @endif
        </span>
    </td>
    <td class="ex-col-params">
        @if ($entree['type'] === 'mois')
            <div class="ex-params-inline">
                <label for="ex-mois">Mois <span class="text-danger" aria-hidden="true">*</span><span class="visually-hidden">(obligatoire)</span></label>
                <input type="month" id="ex-mois" class="form-control ex-mois" value="{{ now()->subMonth()->format('Y-m') }}"
                    min="2010-01" required>
            </div>
        @elseif ($entree['type'] === 'client')
            <span class="text-body-secondary">Client <span class="text-danger" aria-hidden="true">*</span>, contrat, périodes</span>
        @else
            <em class="ex-none">Aucun paramètre</em>
        @endif
    </td>
    <td class="ex-cell-last">
        @if ($entree['type'] === 'client')
            <button type="button" class="btn btn-primary ex-btn" id="ex-ouvrir-heures-client"
                aria-controls="ex-detail-{{ $cle }}" aria-expanded="false" aria-describedby="ex-n-{{ $cle }}">
                <i class="fa-light fa-sliders" aria-hidden="true"></i> Exporter…
            </button>
        @else
            <button type="button" class="btn btn-primary ex-btn" data-export="{{ $cle }}"
                data-url="{{ $entree['url'] }}" aria-describedby="ex-n-{{ $cle }}{{ $entree['type'] === 'mois' ? ' ex-raison-'.$cle : '' }}">
                <i class="fa-light fa-arrow-down-to-line" aria-hidden="true"></i> <span class="ex-btn-label">Exporter</span>
            </button>
            @if ($entree['type'] === 'mois')
                <span class="ex-raison" id="ex-raison-{{ $cle }}" hidden>Indiquez le mois à exporter (MM/AAAA).</span>
            @endif
        @endif
    </td>
</tr>
