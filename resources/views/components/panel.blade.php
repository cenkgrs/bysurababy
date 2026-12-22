@props(['title', 'icon' => null, 'table' => false])
<div {{ $attributes->merge(['class' => 'card mb-3'.($table ? ' has-table' : '')]) }}>
    <header class="card-header">
        <p class="card-header-title">
            @if ($icon)<span class="icon mr-1"><i class="mdi {{ $icon }}"></i></span>@endif
            {{ $title }}
        </p>
        @isset($actions)<div class="card-header-icon">{{ $actions }}</div>@endisset
    </header>
    <div class="card-content">{{ $slot }}</div>
</div>
