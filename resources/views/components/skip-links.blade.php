@props(['links' => [
    ['id' => 'contenu-principal', 'label' => trans('navigation.skip_to_content')],
]])

<ul class="skip-links">
    @foreach ($links as $link)
        <li class="skip-links__item">
            <a href="#{{ $link['id'] }}" class="skip-links__item-link">{{ $link['label'] }}</a>
        </li>
    @endforeach
</ul>
