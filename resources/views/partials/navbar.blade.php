<div class="nav-bar">
    <div class="container mt1 mb2">
        <div class="row">
            <div class="col-lg-12">
                <div class="upper-navbar">
                    <ul>
                        <li><a href="{{ route('products') }}"><span>{{ __("Ürünler") }}</span></a></li>
                        <li><a href="{{ route('categories') }}"><span>{{ __("Kategoriler") }}</span></a></li>
                        @guest
                            <li><a href="{{ route('register') }}"><span>{{ __("Üye Ol") }}</span></a></li>
                            <li><a href="{{ route('login') }}"><span>{{ __("Üye Girişi") }}</span></a></li>
                            <li><a href="{{ route('order.track') }}"><span>{{ __("Sipariş Takip") }}</span></a></li>
                        @else
                            <li><a href="{{ route('orders') }}"><span>{{ __("Siparişlerim") }}</span></a></li>
                        @endguest
                    </ul>
                </div>
            </div>
        </div>
        <div class="row nav">
            <div class="col-lg-12 fixed-container">
                <div class="row">
                    <div class="col-lg-2 col-6">
                        <a href="{{ route('index') }}">@include('partials.logo')</a>
                    </div>
                    <div class="col-lg-6 col-12" id="search-column">
                        <form class="nav-bar-search" action="{{ route('products') }}" method="get" role="search">
                            <input class="form-control dynamic-search" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" autocomplete="off" aria-label="{{ __('Ürün ara') }}" placeholder="{{ __('Aramak istediğiniz ürünün ismini veya kategorisini giriniz') }}...">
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
                                        <button class="btn primary-button" type="button" aria-haspopup="true">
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
                                    <a href="{{ route('login') }}" class="btn primary-button" aria-label="{{ __('Giriş Yap / Üye Ol') }}"><i class="fa fa-user"></i>
                                        <span>{{ __("Giriş Yap / Üye Ol") }}</span>
                                    </a>
                                @endauth
                            </div>
                            <div class="auth">
                                @php($cart_count = app(\App\Services\Cart::class)->count())
                                <a href="{{ route('cart') }}" class="btn primary-button cart-button" aria-label="{{ __('Sepetim') }}"><i class="fa fa-cart-plus"></i>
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
