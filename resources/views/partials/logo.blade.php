@if (setting('logo'))
    <img src="{{ upload_url(setting('logo')) }}" alt="{{ setting('store_name') }}">
@else
    <span class="text-logo">{{ setting('store_name') }}</span>
@endif
