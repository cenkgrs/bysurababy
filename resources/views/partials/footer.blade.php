<div class="footer-clean">
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-12 item footer-about">
                    @include('partials.logo')
                    @if (setting('store_description'))<p>{{ setting('store_description') }}</p>@endif
                    <ul>
                        @foreach (['contact_phone' => 'mdi-phone-outline', 'contact_email' => 'mdi-email-outline', 'contact_address' => 'mdi-map-marker-outline', 'working_hours' => 'mdi-clock-outline'] as $key => $icon)
                            @if (setting($key))<li><i class="mdi {{ $icon }}" aria-hidden="true"></i> {{ setting($key) }}</li>@endif
                        @endforeach
                    </ul>
                    <div class="footer-social">
                        @foreach (['facebook', 'instagram', 'twitter', 'youtube'] as $network)
                            @if (setting('social_'.$network))
                                <a href="{{ setting('social_'.$network) }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($network) }}"><i class="fa fa-{{ $network === 'youtube' ? 'youtube-play' : $network }}"></i></a>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-2 col-6 item">
                    <h3>{{ __('Alışveriş') }}</h3>
                    <ul>
                        <li><a href="{{ route('products') }}"><span>{{ __("Ürünler") }}</span></a></li>
                        <li><a href="{{ route('categories') }}"><span>{{ __("Kategoriler") }}</span></a></li>
                        <li><a href="{{ route('contact') }}"><span>{{ __("İletişim") }}</span></a></li>
                        <li><a href="{{ route('order.track') }}"><span>{{ __("Sipariş Takip") }}</span></a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-6 item">
                    <h3>{{ __("Hakkımızda") }}</h3>
                    <ul>
                        <li><a href="{{ route('blogs') }}">{{ __("Blog") }}</a></li>
                        <li><a href="{{ route('vision') }}">{{ __("Vizyon") }}</a></li>
                        <li><a href="{{ route('mission') }}">{{ __("Misyon") }}</a></li>
                        <li><a href="{{ route('sss') }}">{{ __("Sıkça Sorulan Sorular") }}</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-12 item">
                    <h3>{{ __("Üyelik") }}</h3>
                    <ul>
                        <li><a href="{{ route('preferences') }}">{{ __("Hesabım") }}</a></li>
                        <li><a href="{{ route('orders') }}">{{ __("Siparişlerim") }}</a></li>
                        <li><a href="{{ route('seo', 'iptal-ve-iade') }}">{{ __("İptal ve İade") }}</a></li>
                    </ul>
                </div>
                <div class="col-12 item footer-bottom">
                    <p class="footer-legal">
                        <a href="{{ route('seo', 'mesafeli-satis-sozlesmesi') }}">{{ __('Mesafeli Satış Sözleşmesi') }}</a>
                        <a href="{{ route('seo', 'gizlilik-ve-kvkk') }}">{{ __('Gizlilik ve KVKK') }}</a>
                        <a href="{{ route('seo', 'cerez-politikasi') }}">{{ __('Çerez Politikası') }}</a>
                    </p>
                    @if (setting('iyzico_enabled') && setting('iyzico_api_key') && setting('iyzico_secret_key'))
                        <p class="footer-cards"><i class="fa fa-cc-visa" title="Visa"></i> <i class="fa fa-cc-mastercard" title="Mastercard"></i> <small>{{ __('iyzico ile güvenli ödeme') }}</small></p>
                    @endif
                    <p class="copyright">{{ setting('store_name') }} © {{ date('Y') }}</p>
                </div>
            </div>
        </div>
    </footer>

    @if ($whatsapp = preg_replace('/\D/', '', (string) setting('whatsapp')))
        <a href="https://wa.me/{{ $whatsapp }}" class="float" target="_blank" rel="noopener" aria-label="WhatsApp">
            <i class="fa fa-whatsapp my-float"></i>
        </a>
    @endif
</div>
