<ol class="checkout-steps">
    @foreach ([__('Sepet'), __('Ödeme'), __('Onay')] as $i => $label)
        <li class="{{ $i < $step ? 'done' : '' }} {{ $i === $step ? 'active' : '' }}" @if ($i === $step) aria-current="step" @endif>
            <b>@if ($i < $step)<i class="mdi mdi-check" aria-hidden="true"></i>@else{{ $i + 1 }}@endif</b> {{ $label }}
        </li>
    @endforeach
</ol>
