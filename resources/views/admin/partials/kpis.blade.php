<div class="kpis">
    @foreach ($kpis as [$label, $value, $note])
        <div class="card">
            <div class="card-content">
                <div class="kpi-label">{{ $label }}</div>
                <div class="kpi-value">{{ $value }}</div>
                @if ($note)<div class="kpi-note">{{ $note }}</div>@endif
            </div>
        </div>
    @endforeach
</div>
