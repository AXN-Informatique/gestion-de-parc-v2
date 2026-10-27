{{--
    Cellule du bandeau d'indicateurs (.kpi-strip). Paramètres : label, value, icon, description?,
    tone? (warning|danger|success), status? ['label' => …, 'tone' => …], footnote? (texte réel),
    href? (lien couvrant la cellule), hrefLabel?
--}}
@php
    $classes = ['kpi-strip__item'];
    if (! empty($tone)) {
        $classes[] = 'kpi-strip__item--'.$tone;
    }
@endphp

<div class="{{ implode(' ', $classes) }}">
    <div class="kpi-strip__top">
        <div class="kpi-strip__label">{{ $label }}</div>
        <span class="kpi-strip__icon" aria-hidden="true"><i class="fa-light fa-{{ $icon }}"></i></span>
    </div>

    <div class="kpi-strip__value">{{ $value }}</div>

    @if (! empty($description))
        <div class="small text-body-secondary">{{ $description }}</div>
    @endif

    @if (! empty($status) || ! empty($footnote))
        <div class="kpi-strip__footer">
            @if (! empty($status))
                <span class="status-dot status-dot--{{ $status['tone'] }}">{{ $status['label'] }}</span>
            @endif

            @if (! empty($footnote))
                <span>{{ $footnote }}</span>
            @endif
        </div>
    @endif

    @if (! empty($href))
        <a href="{{ $href }}" class="stretched-link" aria-label="{{ $hrefLabel ?? $label }}"></a>
    @endif
</div>
