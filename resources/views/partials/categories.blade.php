@if (isset($categories) && count($categories))
    <div class="navbar-categories">
        <div class="container">
            <ul>
                @foreach ($categories as $item)
                    <li>
                        <a href="{{ route('category', $item->slug) }}">{{ $item->name }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
