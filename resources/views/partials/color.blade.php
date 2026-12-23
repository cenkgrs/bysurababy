@php($c = config("store.colors.$color"))
<div class="color-circle {{ $class ?? '' }}" data-color="{{ $color }}" style="background: {{ $c[1] ?? '#ddd' }}" title="{{ $c[0] ?? $color }}"></div>
