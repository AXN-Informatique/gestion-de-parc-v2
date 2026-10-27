{{-- Barre de comparaison des variantes (styles inline volontaires : hors maquette) --}}
<nav aria-label="Navigation entre variantes"
    style="position:fixed;left:1rem;bottom:1rem;z-index:2000;background:#212529;color:#fff;border-radius:.5rem;padding:.5rem .75rem;font:12px/1.4 system-ui,sans-serif;box-shadow:0 .5rem 1rem rgba(0,0,0,.3);max-width:calc(100vw - 2rem)">
    <div style="display:flex;gap:.25rem;flex-wrap:wrap;align-items:center">
        <strong style="margin-right:.35rem">Variante</strong>
        @foreach ($variantes as $slug => $label)
            <a href="{{ route('admin.maquettes.fiche-client.show', [$slug, $client]) }}"
                style="color:#fff;padding:.1rem .5rem;border-radius:1rem;text-decoration:none;{{ $slug === $variante ? 'background:#0d6efd' : 'background:#495057' }}">{{ $label }}</a>
        @endforeach
    </div>
</nav>
