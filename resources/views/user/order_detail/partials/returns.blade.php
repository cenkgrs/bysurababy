@foreach ($booking->returns as $return)
    <div class="order mt2">
        <div class="order-header">
            <h6 class="mt-2">{{ __('İade Talebi') }}: {{ $return->status_text }}</h6>
        </div>
        <div class="order-body">
            <p class="mb-2">{{ $return->items->map(fn ($i) => $i->quantity.' x '.$i->item?->name)->implode(', ') }}</p>
            <p class="mb-2"><small>{{ __('Neden') }}: {{ $return->reason }}</small></p>
            @if ($return->status === 'approved')
                <p class="mb-2">{!! nl2br(e(setting('return_instructions'))) !!}</p>
                <p class="mb-2">{!! nl2br(e(setting('contact_address'))) !!}</p>
            @endif
            @if ($return->admin_note)
                <p class="mb-0">{{ $return->admin_note }}</p>
            @endif
        </div>
    </div>
@endforeach
