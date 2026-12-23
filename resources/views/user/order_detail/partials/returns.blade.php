@foreach ($booking->returns as $return)
    <section class="order-card">
        <h3><i class="mdi mdi-keyboard-return" aria-hidden="true"></i> {{ __('İade Talebi') }} <span class="tag {{ ['completed' => 'good', 'rejected' => 'bad'][$return->status] ?? 'wait' }}">{{ $return->status_text }}</span></h3>
        <p>{{ $return->items->map(fn ($i) => $i->quantity.' x '.$i->item?->name)->implode(', ') }}<br><small>{{ __('Neden') }}: {{ $return->reason }}</small></p>
        @if ($return->status === 'approved')
            <p>{!! nl2br(e(setting('return_instructions'))) !!}</p>
            @if (setting('contact_address'))
                <p><b>{{ __('Gönderim adresi') }}</b><br>{!! nl2br(e(setting('contact_address'))) !!}</p>
            @endif
        @endif
        @if ($return->admin_note)
            <p>{{ __('Mağazanın notu') }}: {{ $return->admin_note }}</p>
        @endif
    </section>
@endforeach
