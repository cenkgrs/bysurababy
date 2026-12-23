{{-- Deneme faturası ve önizleme. Gerçek faturanın belgesini entegratör üretir; bu sayfanın her zaman damgası vardır. --}}
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $stamp }} {{ $number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 12px; background: #e9ebee; color: #1c1f24; font: 13px/1.45 Arial, Helvetica, sans-serif; }
        main { position: relative; max-width: 820px; margin: auto; padding: 32px; background: #fff; overflow: hidden; }
        .notice { margin: -32px -32px 24px; padding: 10px 32px; background: #b42318; color: #fff; font-weight: 700; text-align: center; }
        .stamp { position: absolute; inset: 0; display: grid; place-items: center; pointer-events: none; }
        .stamp b { transform: rotate(-28deg); color: rgba(180, 35, 24, .16); font-size: 58px; line-height: 1.2; text-align: center; }
        header, .two { display: flex; gap: 24px; justify-content: space-between; }
        header > *, .two > * { flex: 1; min-width: 0; }
        h1 { margin: 0 0 8px; font-size: 20px; text-align: right; }
        h2 { margin: 24px 0 6px; font-size: 13px; }
        p { margin: 0 0 4px; overflow-wrap: anywhere; }
        dl { display: grid; grid-template-columns: auto auto; gap: 2px 16px; margin: 0; }
        dt { color: #555; }
        dd { margin: 0; text-align: right; overflow-wrap: anywhere; }
        table { width: 100%; margin-top: 24px; border-collapse: collapse; }
        th, td { padding: 7px 6px; border-bottom: 1px solid #d5d8dc; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 300px; max-width: 100%; margin: 16px 0 0 auto; }
        .totals .sum { font-weight: 700; font-size: 15px; }
        .return { margin-top: 28px; border: 1px dashed #888; padding: 12px; }
        .return td { height: 28px; }
        @media (max-width: 600px) { header, .two { flex-direction: column; } h1 { text-align: left; } main { padding: 20px; } .notice { margin: -20px -20px 16px; } .stamp b { font-size: 36px; } .scroll { overflow-x: auto; } }
        @media print { body { padding: 0; background: none; } main { max-width: none; } .notice, .stamp b { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
    </style>
</head>
<body>
@php($date = fn ($value) => \Carbon\Carbon::parse($value)->format('d.m.Y'))
<main>
    <div class="notice">{{ $stamp === 'ÖNİZLEME' ? 'ÖNİZLEME: bu fatura henüz kesilmedi, mali değeri yoktur.' : ($stamp === 'İPTAL EDİLDİ' ? 'İPTAL EDİLDİ. Örnek belgedir, mali değeri yoktur.' : 'ÖRNEKTİR, GEÇERSİZDİR. Deneme amaçlıdır, mali değeri yoktur.') }}</div>
    <div class="stamp" aria-hidden="true"><b>{{ $stamp }}</b></div>
    <header>
        <div>
            <p><b>{{ $data['company']['name'] }}</b></p>
            <p>{{ $data['company']['address'] }}</p>
            <p>{{ $data['company']['tax_office'] }} VKN: {{ $data['company']['tax_no'] }}</p>
        </div>
        <div>
            <h1>{{ \App\Models\Invoices::KINDS[$kind] }}</h1>
            <dl>
                <dt>Fatura no</dt><dd>{{ $number ?? 'Kesilince verilir' }}</dd>
                @if ($uuid)<dt>ETTN</dt><dd>{{ $uuid }}</dd>@endif
                <dt>Tarih</dt><dd>{{ $date($data['issued_at']) }}</dd>
                <dt>Fatura tipi</dt><dd>SATIŞ</dd>
                <dt>Sipariş</dt><dd>{{ $data['order_no'] }}, {{ $date($data['order_date']) }}</dd>
            </dl>
        </div>
    </header>
    <div class="two">
        <div>
            <h2>Sayın</h2>
            <p><b>{{ $data['buyer']['name'] }}</b></p>
            <p>{{ $data['buyer']['address'] }}</p>
            <p>{{ $data['buyer']['zip_no'] }} {{ $data['buyer']['district'] }} / {{ $data['buyer']['city'] }}</p>
            <p>{{ strlen($data['buyer']['tax_no']) === 10 ? trim($data['buyer']['tax_office'].' VKN: ') : 'TCKN:' }} {{ $data['buyer']['tax_no'] }}</p>
            @if ($data['buyer']['email'])<p>{{ $data['buyer']['email'] }}</p>@endif
        </div>
        @if ($kind === 'earchive')
            <div>
                <h2>İnternet satış bilgileri</h2>
                <dl>
                    <dt>Web adresi</dt><dd>{{ $data['internet']['site'] }}</dd>
                    <dt>Ödeme</dt><dd>{{ $data['internet']['method_name'] }}, {{ $date($data['internet']['paid_at']) }}</dd>
                    <dt>Taşıyan</dt><dd>{{ $data['transporter']['name'] }}</dd>
                    <dt>Taşıyan VKN</dt><dd>{{ $data['transporter']['tax_no'] }}</dd>
                    <dt>Gönderim</dt><dd>{{ $date($data['transporter']['date']) }}</dd>
                </dl>
            </div>
        @endif
    </div>
    <div class="scroll">
        <table>
            <thead><tr><th>Mal / hizmet</th><th class="num">Miktar</th><th class="num">Birim fiyat</th><th class="num">KDV</th><th class="num">KDV tutarı</th><th class="num">Tutar</th></tr></thead>
            <tbody>
                @foreach ($data['lines'] as $line)
                    <tr><td>{{ $line['name'] }}</td><td class="num">{{ $line['quantity'] }} adet</td><td class="num">{{ money($line['net'] / $line['quantity']) }} ₺</td><td class="num">%{{ $line['vat_rate'] }}</td><td class="num">{{ money($line['vat']) }} ₺</td><td class="num">{{ money($line['net']) }} ₺</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <dl class="totals">
        <dt>Mal ve hizmet toplamı</dt><dd>{{ money($data['net']) }} ₺</dd>
        @foreach (collect($data['lines'])->groupBy('vat_rate')->sortKeys() as $rate => $lines)
            <dt>KDV (%{{ $rate }})</dt><dd>{{ money($lines->sum('vat')) }} ₺</dd>
        @endforeach
        <dt class="sum">Ödenecek tutar</dt><dd class="sum">{{ money($data['total']) }} ₺</dd>
    </dl>
    @foreach ($data['notes'] as $note)<p>{{ $note }}</p>@endforeach
    @if ($kind === 'earchive')
        <p>İrsaliye yerine geçer.</p>
        <div class="return">
            <b>İade bölümü</b>
            <p>İade ederken doldurup imzalayın ve ürünle birlikte gönderin.</p>
            <table>
                <thead><tr><th>Mal cinsi</th><th>Miktar</th><th>Birim fiyat</th><th>Tutar</th></tr></thead>
                <tbody><tr><td></td><td></td><td></td><td></td></tr></tbody>
            </table>
            <p style="margin-top: 12px">İade edenin adı soyadı, adresi, imzası:</p>
        </div>
    @endif
</main>
</body>
</html>
