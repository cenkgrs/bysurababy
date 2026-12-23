@extends('booking.demo.layout')

@section('content')
    <form class="order-card secure-card" method="post" action="{{ route('payment.demo.finish', $token) }}">
        @csrf
        <input type="hidden" name="card" value="{{ $card }}">
        <input type="hidden" name="brand" value="{{ $brand }}">
        <input type="hidden" name="installment" value="{{ $installment }}">

        <header>
            <span class="secure-badge"><i class="mdi mdi-shield-check" aria-hidden="true"></i></span>
            <div>
                <h1>{{ __('3D Secure Doğrulama') }}</h1>
                <p>{{ __('Ödemeyi tamamlamak için telefonunuza gelen kodu girin.') }}</p>
            </div>
            <i class="fa {{ in_array($brand, ['visa', 'mastercard', 'amex']) ? 'fa-cc-'.$brand : 'fa-credit-card' }}" aria-hidden="true"></i>
        </header>

        <dl class="secure-facts">
            <div><dt>{{ __('İşyeri') }}</dt><dd>{{ setting('store_name') }}</dd></div>
            <div><dt>{{ __('Tutar') }}</dt><dd>{{ money($amount) }} ₺{{ $installment > 1 ? ' ('.$installment.' '.__('taksit').')' : '' }}</dd></div>
            <div><dt>{{ __('Kart') }}</dt><dd>{{ \App\Services\Payments\IyzicoSimulator::BRANDS[$brand] ?? __('Deneme kartı') }}</dd></div>
            <div><dt>{{ __('Tarih') }}</dt><dd>{{ now()->format('d.m.Y H:i') }}</dd></div>
        </dl>

        <label class="code-label" for="code">{{ __('Doğrulama kodu') }}</label>
        <div class="code-field {{ $error ? 'bad' : '' }}">
            <input id="code" name="code" inputmode="numeric" autocomplete="off" maxlength="6" autofocus @if ($error) aria-invalid="true" aria-describedby="code-error" @endif>
            @for ($i = 0; $i < 6; $i++)<span aria-hidden="true"></span>@endfor
        </div>
        @if ($error)
            <p class="code-error" id="code-error" role="alert"><i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i> {{ $error }}</p>
        @endif

        <div class="code-time"><div><i id="bar"></i></div><span>{{ __('Kalan süre') }} <b id="countdown">3:00</b></span></div>

        <button class="btn primary-button w-100" type="submit">{{ __('Onayla ve Öde') }}</button>
        <button class="btn link-button" type="submit" name="cancel" value="1">{{ __('İşlemi iptal et') }}</button>

        <p class="demo-hint"><span>{{ __('Gerçekte bankanın gönderdiği SMS kodu yazılır. Denemede kod:') }} <b>{{ $code }}</b></span> <button type="button" id="fill">{{ __('Kodu yaz') }}</button></p>
    </form>
    <script>
        const code = document.getElementById('code'), cells = document.querySelectorAll('.code-field span');
        const draw = () => {
            code.value = code.value.replace(/\D/g, '');
            cells.forEach((cell, i) => {
                cell.textContent = code.value[i] || '';
                cell.classList.toggle('next', i === Math.min(code.value.length, 5));
            });
        };
        code.addEventListener('input', draw);
        document.getElementById('fill').addEventListener('click', () => { code.value = '{{ $code }}'; draw(); code.focus(); });
        draw();

        const total = 180, ends = Date.now() + total * 1000;
        const timer = setInterval(() => {
            const left = Math.max(0, Math.round((ends - Date.now()) / 1000));
            document.getElementById('countdown').textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
            document.getElementById('bar').style.width = left / total * 100 + '%';
            if (!left) {
                clearInterval(timer);
                document.querySelector('[name=cancel]').click();
            }
        }, 1000);
    </script>
@endsection
