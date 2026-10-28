{{--
    Anneau SVG (répartition). Paramètres : segments [['label' => …, 'value' => …]], centerLabel, ariaLabel.
    Les segments utilisent des tracés SVG calculés ici, sans bibliothèque ni style inline.
--}}
@php
    $total = max(array_sum(array_column($segments, 'value')), 1);
    $circonference = 2 * M_PI * 50;
    $cumul = 0;
    // Interstice entre segments voisins (unités du viewBox), la piste apparaît dans le vide ; aucun interstice pour un segment unique
    $interstice = count($segments) > 1 ? 1.5 : 0;
@endphp

<div class="dashboard-donut d-flex align-items-center gap-4 flex-wrap">
    <svg class="chart chart--donut flex-shrink-0" viewBox="0 0 120 120" role="img" aria-label="{{ $ariaLabel }}">
        <g transform="rotate(-90 60 60)">
            <circle class="chart__track" cx="60" cy="60" r="50" />
            @foreach ($segments as $index => $segment)
                @php
                    $longueur = $circonference * $segment['value'] / $total;
                    $trait = max($longueur - $interstice, 0);
                @endphp
                <circle class="chart__segment chart__segment--{{ $index + 1 }}" cx="60" cy="60" r="50"
                    stroke-dasharray="{{ $trait }} {{ $circonference - $trait }}"
                    stroke-dashoffset="{{ -($cumul + $interstice / 2) }}" />
                @php
                    $cumul += $longueur;
                @endphp
            @endforeach
        </g>
        <text class="chart__center-value" x="60" y="62" text-anchor="middle">{{ $total }}</text>
        <text class="chart__center-label" x="60" y="78" text-anchor="middle">{{ $centerLabel }}</text>
    </svg>

    <ul class="chart-legend flex-grow-1">
        @foreach ($segments as $segment)
            <li class="chart-legend__item">
                <span>{{ $segment['label'] }}</span>
                <span class="chart-legend__value">{{ $segment['value'] }}</span>
            </li>
        @endforeach
    </ul>
</div>
