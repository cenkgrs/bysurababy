@extends('user.layout')

@section('account')
    <form class="order-columns" method="post" action="{{ route('order.return.store', [$booking->request_id, $booking->public_token]) }}">
        @csrf
        <section class="order-card">
            <h3><i class="mdi mdi-shopping" aria-hidden="true"></i> {{ __('Hangi ürünleri iade edeceksiniz?') }}</h3>
            @foreach ($booking->booking_items->filter(fn ($i) => $i->returnable > 0) as $item)
                <div class="order-line">
                    <img src="{{ $item->image_url }}" alt="">
                    <div>
                        {{ $item->name }}
                        <small>{{ $item->variant }}{{ $item->variant ? ' · ' : '' }}{{ money($item->unit_price) }} ₺</small>
                    </div>
                    <label>{{ __('İade adedi') }}
                        <select class="form-control" name="quantity[{{ $item->id }}]">
                            @for ($i = 0; $i <= $item->returnable; $i++)
                                <option value="{{ $i }}" @selected(old("quantity.{$item->id}") == $i)>{{ $i }}</option>
                            @endfor
                        </select>
                    </label>
                </div>
            @endforeach
        </section>

        <section class="order-card">
            <h3><i class="mdi mdi-keyboard-return" aria-hidden="true"></i> {{ __('Sipariş') }} {{ $booking->order_no }}</h3>
            <label class="w-100">{{ __('İade nedeni') }}
                <select class="form-control mt-2" name="reason" required>
                    <option value="">{{ __('Seçin') }}</option>
                    @foreach (config('store.return_reasons') as $reason)
                        <option @selected(old('reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>
            </label>
            <label class="w-100 mt-3">{{ __('Açıklama (isteğe bağlı)') }}
                <textarea class="form-control mt-2" name="description" maxlength="1000" rows="3">{{ old('description') }}</textarea>
            </label>
            <button type="submit" class="btn primary-button w-100 mt-3">{{ __('İade Talebi Oluştur') }}</button>
            <a class="btn secondary-button w-100 mt-2" href="{{ $booking->public_url }}">{{ __('Vazgeç') }}</a>
        </section>
    </form>
@endsection
