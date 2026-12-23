<div class="tabs">
    <input type="radio" name="tab" id="tab1" checked="checked">
    <label for="tab1">{{ __('Ürün Değerlendir') }}</label>

    <input type="radio" name="tab" id="tab2">
    <label for="tab2">{{ __('Onaylanan') }}</label>

    <input type="radio" name="tab" id="tab3">
    <label for="tab3">{{ __('Beklemede') }}</label>

    <input type="radio" name="tab" id="tab4">
    <label for="tab4">{{ __('Reddedilen') }}</label>
  
    <div class="tab-content-wrapper">
        @foreach (['products' => __('Değerlendirilmeyi Bekleyen Ürünlerim'), 'verified' => __('Onaylanan Değerlendirmelerim'), 'waiting' => __('Onay Bekleyen Değerlendirmelerim'), 'denied' => __('Reddedilen Değerlendirmelerim')] as $key => $heading)
            <div id="tab-content-{{ $loop->iteration }}" class="tab-content">
                <div class="panel-custom">
                    <div class="panel-custom-header">
                        <h6>{{ $heading }}</h6>
                    </div>
                    <div class="panel-custom-body">
                        <div class="row user-reviews">
                            @forelse ($reviews[$key] as $entry)
                                @include('user.reviews.partials.review')
                            @empty
                                <p class="mb-0">{{ __('Burada gösterilecek bir şey yok.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
