@extends('user.layout')

@section('account')
    <h5>{{ $review ? __('Değerlendirmeyi Düzenle') : __('Ürünü Değerlendir') }}</h5>

    <div class="row mt-2 align-items-center">
        <div class="col-lg-2 col-3">
            <img class="width-auto h-10" src="{{ $product->image_url }}" alt="">
        </div>
        <div class="col-lg-10 col-9">{{ $product->name }}</div>
    </div>

    <form method="post" action="{{ $action }}">
        @csrf
        <div class="form-panel">
            <label>{{ __('Puanınız') }}</label>
            <div class="star-rating" role="radiogroup">
                @for ($i = 5; $i >= 1; $i--)
                    <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" @checked((int) old('rating', $review?->rating) === $i) required>
                    <label for="star{{ $i }}" title="{{ $i }}"><i class="fa fa-star"></i></label>
                @endfor
            </div>
            <label class="w-100 mt-3">{{ __('Yorumunuz') }}
                <textarea class="form-control mt-2" name="comment" rows="5" maxlength="1000" required>{{ old('comment', $review?->comment) }}</textarea>
            </label>
            <button type="submit" class="btn primary-button mt-3">{{ __('Gönder') }}</button>
        </div>
    </form>
@endsection
