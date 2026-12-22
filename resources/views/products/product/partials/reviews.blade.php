<h3 class="title-main text-center">{{ __('Değerlendirmeler') }}</h3>

<div class="row">
    @forelse ($reviews as $review)
        <div class="col-lg-6">
            <div class="review">
                <div class="d-flex justify-content-between">
                    <strong>{{ $review->person }}</strong>
                    <span class="color-primary" aria-label="{{ $review->rating }} / 5">{{ str_repeat('★', $review->rating).str_repeat('☆', 5 - $review->rating) }}</span>
                </div>
                <p class="mt-2 mb-0">{{ $review->comment }}</p>
            </div>
        </div>
    @empty
        <div class="col-lg-12 text-center">
            {{ __('Henüz değerlendirme bulunmuyor') }}
        </div>
    @endforelse
</div>
