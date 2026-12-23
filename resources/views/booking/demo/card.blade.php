@extends('booking.demo.layout')

@section('content')
    <form class="pay-columns" method="post" action="{{ route('payment.demo.secure', $token) }}">
        @csrf
        <div>
            <section class="order-card">
                <h3><i class="mdi mdi-credit-card-outline" aria-hidden="true"></i> {{ __('Kart Bilgileri') }}</h3>

                <fieldset class="pay-cards">
                    <legend>{{ __('Deneme kartı seçin') }}</legend>
                    @foreach ($cards as $key => [$number, $brand, $result, $error])
                        <label>
                            <input type="radio" name="card" value="{{ $key }}" data-number="{{ $number }}" data-brand="{{ Str::lower($brand) }}" @checked($loop->first)>
                            <i class="fa fa-cc-{{ Str::lower($brand) }}" aria-hidden="true"></i>
                            <span><b>{{ $brand }} •••• {{ substr($number, -4) }}</b><small class="{{ $error ? 'bad' : 'good' }}">{{ $result }}</small></span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="pay-card">
                    <div class="card-visual" aria-hidden="true">
                        <div class="card-front">
                            <div class="card-top"><span class="card-chip"></span><i class="mdi mdi-contactless-payment"></i><i class="fa card-brand"></i></div>
                            <b data-part="number" data-card-number></b>
                            <div class="card-bottom">
                                <span data-part="name"><small>{{ __('Kart sahibi') }}</small>DENEME KARTI</span>
                                <span data-part="date"><small>{{ __('Son kullanma') }}</small>12/30</span>
                            </div>
                        </div>
                        <div class="card-back"><span class="card-strip"></span><span class="card-cvc" data-part="cvc">123</span><small>{{ setting('store_name') }}</small></div>
                    </div>

                    {{-- Alanlar yalnızca gösterim içindir; adları olmadığı için forma dahil edilmez, elle değiştirilemez. --}}
                    <div class="pay-fields">
                        <label>{{ __('Kart numarası') }}<input class="form-control" data-card-number data-shows="number" readonly></label>
                        <label>{{ __('Kart üzerindeki isim') }}<input class="form-control" value="DENEME KARTI" data-shows="name" readonly></label>
                        <div class="demo-row">
                            <label>{{ __('Son kullanma') }}<input class="form-control" value="12/30" data-shows="date" readonly></label>
                            <label>CVC<input class="form-control" value="123" data-shows="cvc" readonly></label>
                        </div>
                    </div>
                </div>
            </section>

            @if (count($installments) > 1)
                <section class="order-card">
                    <h3><i class="mdi mdi-calendar-month-outline" aria-hidden="true"></i> {{ __('Taksit Seçenekleri') }}</h3>
                    <div class="pay-installments">
                        @foreach ($installments as $n)
                            <label>
                                <input type="radio" name="installment" value="{{ $n }}" @checked($n === 1)>
                                <b>{{ $n === 1 ? __('Tek çekim') : $n.' '.__('taksit') }}</b>
                                <span>{{ $n === 1 ? '' : $n.' x ' }}{{ money($amount / $n) }} ₺</span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="order-card">
            <h3><i class="mdi mdi-shopping" aria-hidden="true"></i> {{ __('Sipariş Özeti') }}</h3>
            <div class="pay-lines">
                @foreach ($booking->booking_items as $item)
                    <div class="order-line">
                        <img src="{{ $item->image_url }}" alt="">
                        <div>{{ $item->name }}<small>{{ $item->variant }}{{ $item->variant ? ' · ' : '' }}{{ $item->quantity }} {{ __('adet') }}</small></div>
                        <b>{{ money($item->unit_price * $item->quantity) }} ₺</b>
                    </div>
                @endforeach
            </div>
            <dl class="order-totals">
                <div><dt>{{ __('Ürün toplamı') }}</dt><dd>{{ money($booking->total_price) }} ₺</dd></div>
                <div><dt>{{ __('Kargo') }}</dt><dd>{{ $booking->cargo_price > 0 ? money($booking->cargo_price).' ₺' : __('Bedava') }}</dd></div>
                @if ($booking->payment_fee > 0)
                    <div><dt>{{ __('Hizmet bedeli') }}</dt><dd>{{ money($booking->payment_fee) }} ₺</dd></div>
                @endif
                <div class="total"><dt>{{ __('Ödenecek Tutar') }}</dt><dd>{{ money($amount) }} ₺</dd></div>
            </dl>
            <p class="pay-address"><i class="mdi mdi-map-marker-outline" aria-hidden="true"></i> {{ $booking->ship_name }} {{ $booking->ship_surname }}, {{ $booking->ship_district }} / {{ $booking->ship_city }}</p>
            <button class="btn primary-button w-100" type="submit"><i class="mdi mdi-lock" aria-hidden="true"></i> {{ money($amount) }} ₺ {{ __('Öde') }}</button>
            <p class="demo-secure"><i class="mdi mdi-shield-check" aria-hidden="true"></i> {{ __('3D Secure ile doğrulanır') }}</p>
            <a class="pay-back" href="{{ route('booking') }}">{{ __('Vazgeç, ödeme sayfasına dön') }}</a>
        </aside>
    </form>
    <script>
        const visual = document.querySelector('.card-visual');
        const show = () => {
            const { number, brand } = document.querySelector('[name=card]:checked').dataset;
            document.querySelectorAll('[data-card-number]').forEach(el => el.matches('input') ? el.value = number : el.textContent = number);
            visual.querySelector('.card-brand').className = 'fa card-brand fa-cc-' + brand;
            visual.classList.toggle('alt', brand === 'visa');
        };
        document.querySelectorAll('[name=card]').forEach(el => el.addEventListener('change', show));
        // Seçilen alan kart üzerinde de belirir; güvenlik kodunda kart arkasını döner.
        document.querySelectorAll('[data-shows]').forEach(el => ['focus', 'blur'].forEach(type => el.addEventListener(type, () => {
            visual.querySelector('[data-part=' + el.dataset.shows + ']').classList.toggle('on', type === 'focus');
            visual.classList.toggle('flipped', type === 'focus' && el.dataset.shows === 'cvc');
        })));
        show();
    </script>
@endsection
