<?php

namespace App\Http\Controllers;

use App\Models\Bookings;
use App\Models\Payments;
use App\Services\OrderService;
use Illuminate\Http\Request;

/** Bu adresler oturumsuz çalışır; istekteki tek kullanılan bilgi ödeme anahtarıdır (token). */
class PaymentController extends Controller
{
    public function iyzicoCallback(Request $request, OrderService $orders)
    {
        $payment = $this->find($request);

        if (! $payment) {
            return redirect()->route('cart', status: 303);
        }

        $booking = $orders->settleIyzico($payment);
        $result = match (true) {
            $booking->status === Bookings::INCOMPLETE => 'basarisiz',
            $booking->status === Bookings::AWAITING_PAYMENT => 'bekliyor',
            default => 'tamam',
        };

        return redirect()->to($booking->public_url.'?odeme='.$result, 303);
    }

    /** Müşteri siteye dönmese bile ödemenin işlenmesini sağlar. 2xx dönmezse iyzico yeniden dener. */
    public function iyzicoWebhook(Request $request, OrderService $orders)
    {
        if ($payment = $this->find($request)) {
            $orders->settleIyzico($payment);

            if ($payment->refresh()->status === 'pending') {
                return response('pending', 503);
            }
        }

        return response('ok');
    }

    private function find(Request $request): ?Payments
    {
        $token = $request->input('token');

        return is_string($token) && $token !== '' ? Payments::where('method', 'iyzico')->where('token', $token)->first() : null;
    }
}
