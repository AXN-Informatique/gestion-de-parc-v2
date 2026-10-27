@if (request()->hasAny('s', 'as'))
    <a href="{{ strtok(request()->url(), '?').'?'.http_build_query(request()->except(['s', 'as', 'o'])) }}"
        class="btn btn-secondary"
        title="{!! trans('search-helpers::search.reset') !!}"
        data-bs-toggle="tooltip">
            <i class="fal fa-sync"></i>
            <span class="visually-hidden">{!! trans('search-helpers::search.reset') !!}</span>
    </a>
@endif
