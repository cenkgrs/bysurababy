<div class="nav-bar">
    <div class="upper-navbar">
        <div class="container">
            <span>{{ setting('store_slogan') }}</span>
            <ul>
                @if (setting('contact_phone'))
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', setting('contact_phone')) }}"><i class="fa fa-phone"></i> {{ setting('contact_phone') }}</a></li>
                @endif
                <li><a href="{{ route('order.track') }}">{{ __("Sipariş Takip") }}</a></li>
                <li><a href="{{ route('contact') }}">{{ __("İletişim") }}</a></li>
            </ul>
        </div>
    </div>
    <div class="container">
        <div class="row nav">
            <div class="col-lg-12 fixed-container">
                <div class="row">
                    <div class="col-lg-2 col-6">
                        <a href="{{ route('index') }}">@include('partials.logo')</a>
                    </div>
                    <div class="col-lg-6 col-12" id="search-column">
                        <form class="nav-bar-search" action="{{ route('products') }}" method="get" role="search">
                            <input class="form-control dynamic-search" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" autocomplete="off" aria-label="{{ __('Ürün ara') }}" placeholder="{{ __('Ürün veya kategori arayın') }}">
                            <button class="btn search-button" aria-label="{{ __('Ara') }}">
                                <i class="fa fa-search"></i>
                            </button>
                            <ul class="search-results" hidden></ul>
                        </form>
                    </div>
                    <div class="col-lg-4 col-6">
                        <div class="nav-actions">
                            <div class="auth">
                                @auth
                                    <div class="dropdown">
                                        <button class="btn secondary-button" type="button" aria-haspopup="true">
                                            <i class="fa fa-user"></i>
                                            <span>{{ __("Hesabım") }}</span>
                                        </button>

                                        <div class="dropdown-content">
                                            <a href="{{ route('orders') }}">{{ __("Siparişlerim") }}</a>
                                            <a href="{{ route('addresses') }}">{{ __("Adreslerim") }}</a>
                                            <a href="{{ route('reviews') }}">{{ __("Değerlendirmelerim") }}</a>
                                            <a href="{{ route('favorites') }}">{{ __("Favorilerim") }}</a>
                                            <a href="{{ route('preferences') }}">{{ __("Ayarlarım") }}</a>
                                            <form action="{{ route('logout') }}" method="post">
                                                @csrf
                                                <button type="submit" class="dropdown-logout">{{ __("Çıkış Yap") }}</button>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ route('login') }}" class="btn secondary-button" aria-label="{{ __('Giriş Yap / Üye Ol') }}"><i class="fa fa-user"></i>
                                        <span>{{ __("Giriş Yap") }}</span>
                                    </a>
                                @endauth
                            </div>
                            <div class="auth">
                                @php($cart_count = app(\App\Services\Cart::class)->count())
                                <a href="{{ route('cart') }}" class="btn primary-button cart-button" aria-label="{{ __('Sepetim') }}"><i class="fa fa-shopping-cart"></i>
                                    <span>{{ __("Sepetim") }}</span>
                                    <b class="cart-count" @if (! $cart_count) hidden @endif>{{ $cart_count }}</b>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
