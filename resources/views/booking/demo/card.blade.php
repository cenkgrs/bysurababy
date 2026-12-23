@extends('booking.demo.layout')

@section('content')
    <form class="pay-columns" method="post" action="{{ route('payment.demo.secure', $token) }}">
        @csrf
        <div>
            <section class="order-card">
                <h3><i class="mdi mdi-credit-card-outline" aria-hidden="true"></i> {{ __('Kart Bilgileri') }}</h3>

                <div class="pay-card">
                    <div class="card-visual" aria-hidden="true">
                        <div class="card-front">
                            <div class="card-top"><span class="card-chip"></span><i class="mdi mdi-contactless-payment"></i><i class="fa card-brand"></i></div>
                            <b data-part="number"></b>
                            <div class="card-bottom">
                                <span data-part="name"><small>{{ __('Kart sahibi') }}</small><span data-text="name"></span></span>
                                <span data-part="date"><small>{{ __('Son kullanma') }}</small><span data-text="date"></span></span>
                            </div>
                        </div>
                        <div class="card-back"><span class="card-strip"></span><span class="card-cvc" data-part="cvc"></span><small>{{ setting('store_name') }}</small></div>
                    </div>

                    {{-- Alanların adı yoktur: yazılan kart bilgisi tarayıcıda kalır, sunucuya gönderilmez. --}}
                    <div class="pay-fields">
                        <label>{{ __('Kart numarası') }}<input class="form-control" data-shows="number" inputmode="numeric" autocomplete="off" maxlength="19" placeholder="0000 0000 0000 0000" required></label>
                        <label>{{ __('Kart üzerindeki isim') }}<input class="form-control" data-shows="name" autocomplete="off" maxlength="26" placeholder="{{ __('Ad Soyad') }}" required></label>
                        <div class="demo-row">
                            <label>{{ __('Son kullanma') }}<input class="form-control" data-shows="date" inputmode="numeric" autocomplete="off" maxlength="5" placeholder="{{ __('AA/YY') }}" required></label>
                            <label>CVC<input class="form-control" data-shows="cvc" inputmode="numeric" autocomplete="off" maxlength="3" placeholder="000" required></label>
                        </div>
                        <input type="hidden" name="card" value="basarili">
                        <input type="hidden" name="brand">
                    </div>
                </div>
                <p class="pay-hint">{{ __('Bu bir deneme, istediğiniz rakamları yazabilirsiniz. Yazdıklarınız kaydedilmez.') }} <button type="button" id="fill">{{ __('Örnek kartla doldur') }}</button></p>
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
        const visual = document.querySelector('.card-visual'), form = document.querySelector('.pay-columns');
        const part = name => visual.querySelector(`[data-text=${name}]`) || visual.querySelector(`[data-part=${name}]`);
        const field = Object.fromEntries([...form.querySelectorAll('[data-shows]')].map(el => [el.dataset.shows, el]));
        const digits = el => el.value.replace(/\D/g, '');
        const brandOf = n => /^4/.test(n) ? 'visa' : /^(5[1-5]|2[2-7])/.test(n) ? 'mastercard' : /^3[47]/.test(n) ? 'amex' : /^(9792|65)/.test(n) ? 'troy' : '';

        // Biçimlendirirken imleç, solundaki rakam sayısına göre yerinde kalır.
        const format = (el, text) => {
            const before = el.value.slice(0, el.selectionStart).replace(/\D/g, '').length, atEnd = el.selectionStart === el.value.length;
            if (el.value === text) return;
            el.value = text;
            if (document.activeElement !== el) return;
            let at = 0;
            for (let seen = 0; at < text.length && seen < before; at++) if (/\d/.test(text[at])) seen++;
            el.setSelectionRange(...(atEnd ? [text.length, text.length] : [at, at]));
        };

        const draw = () => {
            const brand = brandOf(digits(field.number)), amex = brand === 'amex';
            const number = digits(field.number).slice(0, amex ? 15 : 16);
            const groups = amex ? [4, 6, 5] : [4, 4, 4, 4];
            const split = (text) => { let i = 0; return groups.map(size => text.slice(i, i += size)).filter(Boolean).join(' '); };
            format(field.number, split(number));
            field.cvc.maxLength = amex ? 4 : 3;
            format(field.cvc, digits(field.cvc).slice(0, field.cvc.maxLength));
            let date = digits(field.date).slice(0, 4);
            if (/^[2-9]/.test(date)) date = ('0' + date).slice(0, 4);
            format(field.date, date.length > 2 ? date.slice(0, 2) + '/' + date.slice(2) : date);

            part('number').textContent = split(number.padEnd(amex ? 15 : 16, '•'));
            part('name').textContent = field.name.value.trim().toLocaleUpperCase('tr') || '{{ __('AD SOYAD') }}';
            part('date').textContent = field.date.value || '{{ __('AA/YY') }}';
            part('cvc').textContent = field.cvc.value || '•••';
            const icon = visual.querySelector('.card-brand');
            icon.className = 'fa card-brand' + (brand && brand !== 'troy' ? ' fa-cc-' + brand : '');
            icon.textContent = brand === 'troy' ? 'troy' : '';
            visual.classList.toggle('alt', brand === 'visa');

            const [month, year] = field.date.value.split('/').map(Number), now = new Date();
            const past = !year || 2000 + year < now.getFullYear() || (2000 + year === now.getFullYear() && month < now.getMonth() + 1);
            field.number.setCustomValidity(number && number.length < (amex ? 15 : 16) ? '{{ __('Kart numarası eksik.') }}' : '');
            field.date.setCustomValidity(field.date.value && (field.date.value.length < 5 || month < 1 || month > 12 || past) ? '{{ __('Geçerli bir son kullanma tarihi yazın.') }}' : '');
            field.cvc.setCustomValidity(field.cvc.value && field.cvc.value.length < field.cvc.maxLength ? '{{ __('Güvenlik kodu eksik.') }}' : '');

            // Sunucuya yalnızca kart kuruluşu ve denemenin sonucu gider.
            form.elements.brand.value = brand;
            form.elements.card.value = number === '{{ $declined }}' ? 'yetersiz' : 'basarili';
        };

        // Yazılan alan kart üzerinde de belirir; güvenlik kodunda kart arkasını döner.
        Object.entries(field).forEach(([name, el]) => {
            el.addEventListener('input', draw);
            ['focus', 'blur'].forEach(type => el.addEventListener(type, () => {
                visual.querySelector(`[data-part=${name}]`).classList.toggle('on', type === 'focus');
                visual.classList.toggle('flipped', type === 'focus' && name === 'cvc');
            }));
        });
        document.getElementById('fill').addEventListener('click', () => {
            Object.assign(field.number, { value: '5528790000000008' });
            field.name.value = 'Deneme Kartı';
            field.date.value = '1230';
            field.cvc.value = '123';
            draw();
        });
        draw();
    </script>
@endsection
