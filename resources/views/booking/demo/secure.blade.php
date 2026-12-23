@extends('booking.demo.layout')

@section('content')
    <form class="demo-card" method="post" action="{{ route('payment.demo.finish', $token) }}">
        @csrf
        <input type="hidden" name="card" value="{{ $card }}">
        <input type="hidden" name="installment" value="{{ $installment }}">
        <header>
            <strong><i class="mdi mdi-shield-check" aria-hidden="true"></i> {{ __('3D Secure Doğrulama') }}</strong>
            <span>{{ __('Kalan süre') }}<b id="countdown">3:00</b></span>
        </header>

        <dl class="facts">
            <dt>{{ __('İşyeri') }}</dt><dd>{{ setting('store_name') }}</dd>
            <dt>{{ __('Tutar') }}</dt><dd>{{ money($amount) }} ₺{{ $installment > 1 ? ' ('.$installment.' '.__('taksit').')' : '' }}</dd>
            <dt>{{ __('Tarih') }}</dt><dd>{{ now()->format('d.m.Y H:i') }}</dd>
            <dt>{{ __('Kart') }}</dt><dd>**** **** **** {{ substr($cards[$card][0], -4) }}</dd>
        </dl>

        <label>{{ __('Telefonunuza gelen doğrulama kodu') }}
            <input class="form-control demo-code @if ($error) is-invalid @endif" name="code" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="••••••" autofocus>
        </label>
        @if ($error)
            <p class="text-danger" role="alert">{{ $error }}</p>
        @endif
        <p class="demo-hint">{{ __('Gerçekte bankanın gönderdiği SMS kodu yazılır. Denemede kod:') }} <b>{{ $code }}</b></p>

        <button class="btn primary-button w-100" type="submit">{{ __('Onayla') }}</button>
        <button class="btn link-button" type="submit" name="cancel" value="1">{{ __('İşlemi iptal et') }}</button>
    </form>
    <script>
        let left = 180;
        const timer = setInterval(() => {
            left--;
            document.getElementById('countdown').textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
            if (left <= 0) {
                clearInterval(timer);
                document.querySelector('[name=cancel]').click();
            }
        }, 1000);
    </script>
@endsection
