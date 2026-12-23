@props(['title' => null, 'icon' => null, 'table' => false])
<section {{ $attributes->merge(['class' => 'panel'.($table ? ' has-table' : '')]) }}>
    @if ($title || isset($actions))
        <header class="panel-head">
            @if ($title)<h2>@if ($icon)<i class="mdi {{ $icon }}" aria-hidden="true"></i>@endif{{ $title }}</h2>@endif
            @isset($actions)<div class="panel-actions">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div class="panel-body">{{ $slot }}</div>
</section>
