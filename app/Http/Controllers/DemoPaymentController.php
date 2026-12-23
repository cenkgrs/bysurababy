<?php

namespace App\Http\Controllers;

use App\Models\Bookings;
use App\Models\Payments;
use App\Services\Payments\IyzicoSimulator;
use Illuminate\Http\Request;

/** iyzico anahtarı yokken açılan örnek kart formu ve 3D ekranı. Kart alanları formla gönderilmez. */
class DemoPaymentController extends Controller
{
    public function card(string $token)
    {
        $payment = $this->payment($token);

        return $payment ? view('booking.demo.card', $this->data($payment) + ['booking' => $payment->booking()->with('booking_items.product')->first(), 'installments' => $this->installments()]) : redirect()->route('cart');
    }

    public function secure(Request $request, string $token)
    {
        if (! $payment = $this->payment($token)) {
            return redirect()->route('cart');
        }

        $card = $request->input('card');
        $installment = $request->integer('installment', 1);

        return view('booking.demo.secure', $this->data($payment) + [
            'card' => is_string($card) && isset(IyzicoSimulator::CARDS[$card]) ? $card : 'basarili',
            'installment' => in_array($installment, $this->installments(), true) ? $installment : 1,
            'error' => null,
        ]);
    }

    public function finish(Request $request, string $token)
    {
        if (! $payment = $this->payment($token)) {
            return redirect()->route('cart');
        }

        $input = $request->validate(['card' => 'required|in:'.implode(',', array_keys(IyzicoSimulator::CARDS)), 'installment' => 'required|integer|between:1,12', 'code' => 'nullable|string|max:10']);

        if (! $request->boolean('cancel') && ($input['code'] ?? '') !== IyzicoSimulator::CODE) {
            return view('booking.demo.secure', $this->data($payment) + ['card' => $input['card'], 'installment' => (int) $input['installment'], 'error' => __('Kod hatalı, tekrar deneyin.')]);
        }

        IyzicoSimulator::finish($token, $request->boolean('cancel') ? 'iptal' : $input['card'], (int) $input['installment']);

        return redirect()->route('payment.iyzico.callback', ['token' => $token], 303);
    }

    private function payment(string $token): ?Payments
    {
        abort_unless(IyzicoSimulator::allowed() && str_starts_with($token, IyzicoSimulator::PREFIX), 404);
        $payment = Payments::where('method', 'iyzico')->where('token', $token)->where('status', 'pending')->first();

        return $payment?->booking()->first()?->status === Bookings::AWAITING_PAYMENT ? $payment : null;
    }

    private function data(Payments $payment): array
    {
        return ['token' => $payment->token, 'amount' => $payment->amount, 'cards' => IyzicoSimulator::CARDS, 'code' => IyzicoSimulator::CODE];
    }

    private function installments(): array
    {
        return array_values(array_filter([1, 2, 3, 6, 9, 12], fn ($n) => $n <= max(1, (int) setting('iyzico_installments'))));
    }
}
