@extends('booking.demo.layout')

@section('content')
    <form class="demo-card" method="post" action="{{ route('payment.demo.secure', $token) }}">
        @csrf
        <header>
            @include('partials.logo')
            <span>{{ __('Ödenecek Tutar') }}<b>{{ money($amount) }} ₺</b></span>
        </header>

        <div class="card-visual" aria-hidden="true">
            <i class="mdi mdi-credit-card-wireless"></i>
            <b data-card-number></b>
            <span>DENEME KARTI<small>12/30</small></span>
        </div>

        <fieldset>
            <legend>{{ __('Deneme kartı') }}</legend>
            <div class="filter-pills">
                @foreach ($cards as $key => [$number, $brand, $result])
                    <label><input type="radio" name="card" value="{{ $key }}" data-number="{{ $number }}" @checked($loop->first)><span>{{ $result }}</span></label>
                @endforeach
            </div>
        </fieldset>

        {{-- Alanlar yalnızca gösterim içindir; adları olmadığı için forma dahil edilmez, elle değiştirilemez. --}}
        <label>{{ __('Kart üzerindeki isim') }}<input class="form-control" value="DENEME KARTI" readonly></label>
        <label>{{ __('Kart numarası') }}<input class="form-control" data-card-number readonly></label>
        <div class="demo-row">
            <label>{{ __('Son kullanma') }}<input class="form-control" value="12/30" readonly></label>
            <label>CVC<input class="form-control" value="123" readonly></label>
        </div>

        @if (count($installments) > 1)
            <label>{{ __('Taksit') }}
                <select class="form-control" name="installment">
                    @foreach ($installments as $n)
                        <option value="{{ $n }}">{{ $n === 1 ? __('Tek çekim') : $n.' x '.money($amount / $n).' ₺' }}</option>
                    @endforeach
                </select>
            </label>
        @endif

        <p class="demo-secure"><i class="mdi mdi-shield-check" aria-hidden="true"></i> {{ __('3D Secure ile doğrulanır') }}</p>
        <button class="btn primary-button w-100" type="submit">{{ money($amount) }} ₺ {{ __('Öde') }}</button>
        <a href="{{ route('booking') }}">{{ __('Vazgeç, ödeme sayfasına dön') }}</a>
    </form>
    <script>
        const show = () => {
            const number = document.querySelector('[name=card]:checked').dataset.number;
            document.querySelectorAll('[data-card-number]').forEach(el => el.matches('input') ? el.value = number : el.textContent = number);
        };
        document.querySelectorAll('[name=card]').forEach(el => el.addEventListener('change', show));
        show();
    </script>
@endsection
