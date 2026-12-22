@php($max = max(1, collect($rows)->max()))
@if (collect($rows)->sum() == 0)
    <p class="text-muted mb-0">Bu aralıkta kayıt yok.</p>
@else
    <dl class="bars">
        @foreach ($rows as $name => $value)
            <dt>{{ $name }}</dt>
            <dd><span class="bar" style="width: {{ round($value / $max * 80, 1) }}%"></span><span>{{ number_format($value, 0, ',', '.') }}</span></dd>
        @endforeach
    </dl>
@endif
