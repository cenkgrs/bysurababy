@extends('index')

@section('head')
    @php($chips = $category ? $category->subCategories : $categories)
    @if ($chips->count() > 1)
        <nav class="head-chips" aria-label="{{ $category ? __('Alt kategoriler') : __('Kategoriler') }}">
            @foreach ($chips as $chip)
                @if ($category)
                    <a class="{{ $sub_category?->id === $chip->id ? 'active' : '' }}" href="{{ route('products', $keep + ['sub_category' => $chip->id]) }}">{{ $chip->name }}</a>
                @else
                    <a href="{{ route('category', ['slug' => $chip->slug] + $keep) }}">@if ($chip->image_url)<img src="{{ $chip->image_url }}" alt="">@endif {{ $chip->name }}</a>
                @endif
            @endforeach
        </nav>
    @endif
@endsection

@section('content')

    <form class="product-listing" action="{{ route('products') }}" method="get">
        @foreach (array_intersect_key($keep, ['q' => 1]) + $place as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach

        @include ('products.partials.filter')

        <div>
            <div class="list-bar">
                <b>{{ $products->total() }} {{ __('ürün') }}</b>
                <button class="btn filter-toggle" type="button" aria-expanded="false" aria-controls="filters"><i class="mdi mdi-tune" aria-hidden="true"></i> {{ __('Filtrele') }}</button>
                <select name="sort" class="form-control auto-submit" aria-label="{{ __('Sıralama') }}">
                    @foreach ($sorts as $key => $label)
                        <option value="{{ $key }}" @selected(($keep['sort'] ?? 'new') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if ($active)
                <div class="active-filters">
                    @foreach ($active as $label => $url)
                        <a href="{{ $url }}" aria-label="{{ $label }} {{ __('seçimini kaldır') }}">{{ $label }} <i class="mdi mdi-close" aria-hidden="true"></i></a>
                    @endforeach
                    <a class="clear" href="{{ route('products') }}">{{ __('Temizle') }}</a>
                </div>
            @endif

            @include ('products.partials.list')
        </div>
    </form>

@endsection
