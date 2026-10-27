{{--
    Cellule du bandeau d'indicateurs (.kpi-strip). Paramètres : label, value, icon, description?,
    tone? (warning|danger|success), status? ['label' => …, 'tone' => …],
    trend? ['value' => …, 'direction' => up|down, 'period' => …], demo? (bool, badge « Démo »),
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

    @if (! empty($status) || ! empty($trend) || ! empty($demo))
        <div class="kpi-strip__footer">
            @if (! empty($status))
                <span class="status-dot status-dot--{{ $status['tone'] }}">{{ $status['label'] }}</span>
            @endif

            @if (! empty($trend))
                <span class="kpi-trend kpi-trend--{{ $trend['direction'] }}">
                    <i class="fa-light fa-arrow-trend-{{ $trend['direction'] }}" aria-hidden="true"></i>
                    {{ $trend['value'] }}
                    <span class="fw-normal">{{ $trend['period'] }}</span>
                </span>
            @endif

            @if (! empty($demo))
                <span class="badge-demo">Démo</span>
            @endif
        </div>
    @endif

    @if (! empty($href))
        <a href="{{ $href }}" class="stretched-link" aria-label="{{ $hrefLabel ?? $label }}"></a>
    @endif
</div>
