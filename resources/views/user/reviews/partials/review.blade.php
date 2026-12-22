@php($product = $key === 'products' ? $entry['product'] : $entry->product)
<div class="col-lg-6">
    <div class="review">
        <div class="row">
            <div class="col-lg-4 col-4">
                <div class="review-image">
                    <img src="{{ $product->image_url }}" alt="">
                </div>
            </div>
            <div class="col-lg-8 col-8">
                <div class="review-title">
                    {{ $product->name }}
                </div>
                <div class="review-summary">
                    @if ($key === 'products')
                        <a href="{{ route('addReviewGet', $product->id) }}" class="btn review-button primary-button">{{ __("Ürünü Değerlendir") }}</a>
                    @else
                        <span class="color-primary">{{ str_repeat('★', $entry->rating) }}</span> {{ $entry->comment }}
                        <div class="d-flex gap-2 mt-2">
                            <a href="{{ route('editReviewGet', $entry->id) }}" class="btn review-button primary-button">{{ __("Düzenle") }}</a>
                            <form method="post" action="{{ route('deleteReview', $entry->id) }}" data-confirm="{{ __('Değerlendirmeniz silinsin mi?') }}">
                                @csrf
                                <button class="btn review-button secondary-button">{{ __("Sil") }}</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
