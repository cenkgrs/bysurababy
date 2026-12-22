@extends('user.layout')

@section('account')
    <form method="post" action="{{ route('order.return.store', [$booking->request_id, $booking->public_token]) }}">
        @csrf
        <p>{{ __('Sipariş No') }}: <b class="color-primary">{{ $booking->order_no }}</b></p>

        <div class="cart-products">
            @foreach ($booking->booking_items->filter(fn ($i) => $i->returnable > 0) as $item)
                <div class="cart-product">
                    <div class="row align-items-center">
                        <div class="col-lg-2 col-3"><div class="cart-product-image"><img src="{{ $item->image_url }}" alt=""></div></div>
                        <div class="col-lg-6 col-9">
                            <div class="cart-product-title">{{ $item->name }}</div>
                            <div class="cart-product-category">{{ $item->variant }}</div>
                            <div class="cart-product-price"><h5>{{ money($item->unit_price) }} ₺</h5></div>
                        </div>
                        <div class="col-lg-4 col-12">
                            <label class="font-small w-100">{{ __('İade adedi') }}
                                <select class="form-control mt-1" name="quantity[{{ $item->id }}]">
                                    @for ($i = 0; $i <= $item->returnable; $i++)
                                        <option value="{{ $i }}" @selected(old("quantity.{$item->id}") == $i)>{{ $i }}</option>
                                    @endfor
                                </select>
                            </label>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="form-panel">
            <label class="font-small w-100">{{ __('İade nedeni') }}
                <select class="form-control mt-2" name="reason" required>
                    <option value="">{{ __('Seçin') }}</option>
                    @foreach (config('store.return_reasons') as $reason)
                        <option @selected(old('reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-small w-100 mt-3">{{ __('Açıklama (isteğe bağlı)') }}
                <textarea class="form-control mt-2" name="description" maxlength="1000" rows="3">{{ old('description') }}</textarea>
            </label>
            <button type="submit" class="btn primary-button mt-3">{{ __('İade Talebi Oluştur') }}</button>
            <a class="btn secondary-button mt-3" href="{{ $booking->public_url }}">{{ __('Vazgeç') }}</a>
        </div>
    </form>
@endsection
