<h2 class="section-title" id="degerlendirmeler">{{ __('Değerlendirmeler') }}</h2>

@if ($reviews->isEmpty())
    <p class="text-muted">{{ __('Henüz değerlendirme bulunmuyor') }}</p>
@else
    <div class="reviews-layout">
        <aside class="review-summary-card">
            <b>{{ number_format($reviews->avg('rating'), 1, ',') }}</b>
            @include('partials.stars', ['rating' => $reviews->avg('rating')])
            <small>{{ $reviews->count() }} {{ __('değerlendirme') }}</small>
            <dl>
                @foreach ([5, 4, 3, 2, 1] as $star)
                    @php($n = $reviews->where('rating', $star)->count())
                    <dt>{{ $star }} <span aria-hidden="true">★</span><span class="sr-only">{{ __('yıldız') }}</span></dt>
                    <dd><i style="width: {{ round($n / $reviews->count() * 100) }}%"></i></dd>
                    <dd>{{ $n }}</dd>
                @endforeach
            </dl>
        </aside>
        <div>
            @foreach ($reviews as $review)
                <article class="review-item" @if ($loop->index >= 5) hidden @endif>
                    <span class="review-avatar" aria-hidden="true">{{ mb_substr($review->person, 0, 1) }}</span>
                    <div>
                        <header>
                            <strong>{{ $review->person }}</strong>
                            <time datetime="{{ $review->created_at?->toDateString() }}">{{ $review->created_at?->translatedFormat('d F Y') }}</time>
                        </header>
                        @include('partials.stars', ['rating' => $review->rating])
                        <p>{{ $review->comment }}</p>
                    </div>
                </article>
            @endforeach
            @if ($reviews->count() > 5)
                <button type="button" class="btn secondary-button show-reviews">{{ __('Bütün değerlendirmeleri göster') }} ({{ $reviews->count() }})</button>
            @endif
        </div>
    </div>
@endif
