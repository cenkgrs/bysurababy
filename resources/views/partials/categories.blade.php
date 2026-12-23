@php($menu = \App\Models\Categories::listed())
@if ($menu->isNotEmpty())
    <nav class="navbar-categories" aria-label="{{ __('Kategoriler') }}">
        <div class="container">
            <ul>
                <li><a href="{{ route('products') }}" class="{{ request()->routeIs('products') && empty($category) ? 'active' : '' }}">{{ __('Tüm Ürünler') }}</a></li>
                @foreach ($menu as $item)
                    <li><a href="{{ route('category', $item->slug) }}" class="{{ isset($category) && $category?->is($item) ? 'active' : '' }}">{{ $item->name }}</a></li>
                @endforeach
            </ul>
        </div>
    </nav>
@endif
