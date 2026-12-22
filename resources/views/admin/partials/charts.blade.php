@push('scripts')
    <script src="{{ asset('vendor/chart.min.js') }}" defer></script>
@endpush
<div class="row">
    @foreach ([['total', 'Günlük ciro (₺)', 'bar'], ['visitors', 'Günlük ziyaretçi', 'line']] as [$key, $label, $type])
        <div class="col-lg-6">
            <x-panel :title="$label">
                <div class="chart">
                    <canvas data-chart="{{ $type }}" data-money="{{ $key === 'total' ? 1 : 0 }}" data-label="{{ $label }}" role="img" aria-label="{{ $label }}"
                        data-days="{{ json_encode(array_column($report['days'], 'day')) }}" data-values="{{ json_encode(array_column($report['days'], $key)) }}"></canvas>
                </div>
            </x-panel>
        </div>
    @endforeach
</div>
