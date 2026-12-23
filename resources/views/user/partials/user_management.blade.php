<nav class="side-nav" aria-label="{{ __('Hesabım') }}">
    @foreach (['orders' => [__('Siparişlerim'), 'mdi-cart-outline'], 'reviews' => [__('Değerlendirmelerim'), 'mdi-comment-outline'], 'favorites' => [__('Favorilerim'), 'mdi-heart-outline'], 'addresses' => [__('Adreslerim'), 'mdi-map-marker-outline'], 'preferences' => [__('Ayarlarım'), 'mdi-cog-outline']] as $name => [$label, $icon])
        <a href="{{ route($name) }}" @if (request()->routeIs($name, $name === 'orders' ? 'order*' : $name)) class="active" aria-current="page" @endif><i class="mdi {{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
    @endforeach
</nav>
