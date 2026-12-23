@foreach (['contact_phone' => 'mdi-phone-outline', 'contact_email' => 'mdi-email-outline', 'contact_address' => 'mdi-map-marker-outline', 'working_hours' => 'mdi-clock-outline'] as $key => $icon)
    @if (setting($key))
        <div class="contact-line"><i class="mdi {{ $icon }}" aria-hidden="true"></i><span>{!! nl2br(e(setting($key))) !!}</span></div>
    @endif
@endforeach
