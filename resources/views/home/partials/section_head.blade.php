<div class="section-head">
    <h2>{{ $text }}</h2>
    @isset($link)
        <a href="{{ $link }}">{{ __('Tümünü Gör') }} <i class="fa fa-angle-right" aria-hidden="true"></i></a>
    @endisset
</div>
