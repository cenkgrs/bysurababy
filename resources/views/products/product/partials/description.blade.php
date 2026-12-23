@if ($main->description)
    <div class="row mt2">
        <div class="col-lg-12">
            <h2 class="section-title">{{ __('Ürün Açıklaması') }}</h2>
            <div class="rich-text">{!! $main->description !!}</div>
        </div>
    </div>
@endif
