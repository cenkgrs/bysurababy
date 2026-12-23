@if ($booking->canCancel())
    <form method="POST" action="{{ route('order.cancel', [$booking->request_id, $booking->public_token]) }}" data-confirm="{{ __('Siparişi iptal etmek istediğinize emin misiniz?') }}">
        @csrf
        <button type="submit" class="btn secondary-button">{{ __('İptal Et') }}</button>
    </form>
@elseif ($booking->canReturn())
    <a href="{{ route('order.return', [$booking->request_id, $booking->public_token]) }}" class="btn secondary-button">{{ __('İade Et') }}</a>
@endif
