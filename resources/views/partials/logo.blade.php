@if (setting('logo'))
    <img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('store_name') }}">
@else
    <span class="text-logo"><span class="logo-mark" aria-hidden="true">{{ \App\Support\Brand::initial() }}</span>{{ setting('store_name') }}</span>
@endif
