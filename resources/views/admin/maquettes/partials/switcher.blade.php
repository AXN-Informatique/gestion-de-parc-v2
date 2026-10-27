{{-- Barre de comparaison des maquettes (hors maquette elle-même : styles inline volontaires) --}}
<nav aria-label="Navigation entre maquettes"
    style="position:fixed;left:1rem;bottom:1rem;z-index:2000;background:#212529;color:#fff;border-radius:.5rem;padding:.5rem .75rem;font:12px/1.4 system-ui,sans-serif;box-shadow:0 .5rem 1rem rgba(0,0,0,.3);max-width:calc(100vw - 2rem)">
    <div style="display:flex;gap:.25rem;flex-wrap:wrap;align-items:center;margin-bottom:.35rem">
        <strong style="margin-right:.35rem">Thème</strong>
        @foreach ($themes as $slug => $label)
            <a href="{{ route('admin.maquettes.show', [$slug, $ecran]) }}"
                style="color:#fff;padding:.1rem .5rem;border-radius:1rem;text-decoration:none;{{ $slug === $theme ? 'background:#0d6efd' : 'background:#495057' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div style="display:flex;gap:.25rem;flex-wrap:wrap;align-items:center">
        <strong style="margin-right:.35rem">Écran</strong>
        @foreach ($ecrans as $slug => $label)
            <a href="{{ route('admin.maquettes.show', [$theme, $slug]) }}"
                style="color:#fff;padding:.1rem .5rem;border-radius:1rem;text-decoration:none;{{ $slug === $ecran ? 'background:#0d6efd' : 'background:#495057' }}">{{ $label }}</a>
        @endforeach
    </div>
</nav>
