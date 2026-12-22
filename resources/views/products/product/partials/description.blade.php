@if ($main->description)
    <div class="row mt2">
        <div class="col-lg-12">
            <h3 class="title-main text-center">{{ __('Ürün Açıklaması') }}</h3>
            <div class="rich-text">{!! $main->description !!}</div>
        </div>
    </div>
@endif
