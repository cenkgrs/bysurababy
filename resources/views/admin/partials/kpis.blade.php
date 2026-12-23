{{-- Satır: [ad, değer, açıklama, simge, önceki döneme göre yüzde değişim] --}}
<div class="kpis">
    @foreach ($kpis as $kpi)
        <div class="panel kpi">
            <div class="kpi-label">@isset($kpi[3])<i class="mdi {{ $kpi[3] }}" aria-hidden="true"></i>@endisset{{ $kpi[0] }}</div>
            <div class="kpi-value">{{ $kpi[1] }}</div>
            <div class="kpi-note">
                @isset($kpi[4])<span class="{{ $kpi[4] >= 0 ? 'up' : 'down' }}"><i class="mdi {{ $kpi[4] >= 0 ? 'mdi-arrow-up' : 'mdi-arrow-down' }}" aria-hidden="true"></i>%{{ abs($kpi[4]) }}</span> önceki döneme göre @endisset
                {{ $kpi[2] }}
            </div>
        </div>
    @endforeach
</div>
