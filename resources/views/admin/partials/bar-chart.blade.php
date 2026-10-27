{{--
    Barres SVG verticales. Paramètres : labels [string], values [int], ariaLabel.
    Géométrie calculée ici (viewBox 600 × 210), défilement horizontal sur mobile.
--}}
@php
    $largeur = 600;
    $base = 180;
    $hauteurMax = 150;
    $maximum = max(max($values), 1);
    $pas = $largeur / count($values);
    $barre = $pas * 0.5;
@endphp

<div class="chart-scroll">
    <svg class="chart chart--bars" viewBox="0 0 {{ $largeur }} 210" role="img" aria-label="{{ $ariaLabel }}">
        @foreach ([0, 0.5, 1] as $palier)
            <line class="chart__grid" x1="0" x2="{{ $largeur }}"
                y1="{{ $base - $hauteurMax * $palier }}" y2="{{ $base - $hauteurMax * $palier }}" />
        @endforeach

        @foreach ($values as $index => $value)
            @php
                $hauteur = $hauteurMax * $value / $maximum;
                $x = $index * $pas + ($pas - $barre) / 2;
            @endphp
            <rect class="chart__bar" x="{{ $x }}" y="{{ $base - $hauteur }}" width="{{ $barre }}"
                height="{{ $hauteur }}" rx="3" />
            <text class="chart__axis" x="{{ $x + $barre / 2 }}" y="{{ $base - $hauteur - 6 }}" text-anchor="middle">{{ $value }}</text>
            <text class="chart__axis" x="{{ $x + $barre / 2 }}" y="200" text-anchor="middle">{{ $labels[$index] }}</text>
        @endforeach
    </svg>
</div>
