@if (setting('ga4_id') || setting('gtm_id') || setting('meta_pixel_id'))
    {{-- Ölçüm ve reklam kodları yalnızca onay verildikten sonra yüklenir. --}}
    <div class="cookie-bar" hidden>
        <p>{{ __('Deneyiminizi iyileştirmek için analitik ve pazarlama çerezleri kullanmak istiyoruz.') }} <a class="color-primary" href="{{ route('seo', 'cerez-politikasi') }}">{{ __('Ayrıntılar') }}</a></p>
        <div>
            <button type="button" class="btn secondary-button" data-consent="no">{{ __('Reddet') }}</button>
            <button type="button" class="btn primary-button" data-consent="yes">{{ __('Kabul Et') }}</button>
        </div>
    </div>
@endif
