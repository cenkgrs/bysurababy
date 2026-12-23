@extends('admin.index', ['title' => $group['title']])

@section('page-intro', $group['intro'])

@section('content')
    <div class="with-tabs">
    @include('admin.partials.settings_nav')
    <form method="post" action="{{ route('admin.settings.save', $key) }}" enctype="multipart/form-data" id="settings-form">
        @csrf

        @foreach ($group['sections'] as $section => $fields)
            <x-panel :title="$section">
                @if ($section === 'Renkler')
                    <div class="palettes" role="group" aria-label="Hazır paletler">
                        @foreach (config('store.palettes') as $name => $colors)
                            <button type="button" data-colors="{{ implode(',', $colors) }}">
                                <span>@foreach ($colors as $color)<i style="background: {{ $color }}"></i>@endforeach</span>{{ $name }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div class="row">
                    @foreach ($fields as $field => $f)
                        @include('admin.settings.field', ['value' => old($field, setting($field))])
                    @endforeach
                </div>

                @if ($section === 'Renkler')
                    <div class="theme-preview" aria-hidden="true">
                        <b data-c="0" data-text>Başlık ve fiyat 299,90 ₺</b>
                        <span data-c="0">Sepete Ekle</span>
                        <span data-c="3">1. kutu</span>
                        <span data-c="0">2. kutu</span>
                        <span data-c="2">3. kutu</span>
                    </div>
                @endif
                @if (str_starts_with($section, 'iyzico'))
                    <p class="text-muted mb-2">iyzico panelindeki bildirim (webhook) ayarına yazılacak adres: <code>{{ route('payment.iyzico.webhook') }}</code><br>Zorunlu değildir; müşteri ödeme sonrası tarayıcıyı kapatırsa siparişin daha hızlı onaylanmasını sağlar.</p>
                    @if (app(\App\Services\Payments\IyzicoGateway::class)->demo())
                        <p class="alert alert-info">Anahtar girilmediği için kart ödemesi deneme modunda: müşteri örnek kart formunu ve 3D ekranını görür, para çekilmez. Anahtarları kaydettiğinizde gerçek iyzico ödemesi başlar.</p>
                    @endif
                    <button class="btn btn-outline-primary btn-sm" form="test-iyzico">Kayıtlı anahtarları sına</button>
                @endif
                @if ($section === 'Nilvera')
                    <button class="btn btn-outline-primary btn-sm" form="test-fatura">Kayıtlı anahtarı sına</button>
                @endif
                @if ($key === 'eposta')
                    <button class="btn btn-outline-primary btn-sm" form="test-eposta">Kayıtlı ayarla deneme e-postası gönder</button>
                @endif
            </x-panel>
        @endforeach

        <div class="save-bar"><button class="btn btn-primary">Kaydet</button></div>
    </form>
    </div>

    @foreach (['iyzico', 'eposta', 'fatura'] as $service)
        <form method="post" action="{{ route('admin.settings.test', $service) }}" id="test-{{ $service }}">@csrf</form>
    @endforeach
@endsection
