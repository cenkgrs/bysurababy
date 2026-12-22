@extends('index')

@section('content')

    <div class="product-index mt5 mt0-m">
        <div class="row mt2">
            <div class="col-lg-5 mt2">
                @include('products.product.partials.photo')
            </div>
            <div class="col-lg-7">
                @include('products.product.partials.details')
            </div>
        </div>

        @include('products.product.partials.description')

        <div class="row mt2">
            <div class="col-lg-12">
                @include('products.product.partials.similar_products')
            </div>
        </div>

        <div class="row mt2">
            <div class="col-lg-12">
                @include('products.product.partials.reviews')
            </div>
        </div>
    </div>

    @php
        $schema = [
            '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'sku' => $product->code, 'image' => $photos->all(),
            'description' => $meta_description,
            'offers' => ['@type' => 'Offer', 'priceCurrency' => 'TRY', 'price' => number_format($product->price->sale_price, 2, '.', ''), 'url' => route('product', $product->id),
                'availability' => 'https://schema.org/'.($product->stock > 0 ? 'InStock' : 'OutOfStock')],
        ];
        if ($reviews->isNotEmpty()) {
            $schema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($reviews->avg('rating'), 1), 'reviewCount' => $reviews->count()];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <script>
        Store.events.push(['view_item', {!! json_encode(['value' => $product->price->sale_price, 'items' => [['item_id' => (string) $product->id, 'item_name' => $product->name, 'price' => $product->price->sale_price]]], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}]);
    </script>

@endsection
