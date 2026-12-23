<?php

namespace App\Http\Controllers;

use App\Models\Bookings;
use App\Services\Cargo\CargoTracker;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const WITH = ['booking_items.product.category', 'billing', 'contact', 'cargo.carrier', 'returns.items.item', 'refunds', 'payments', 'invoices'];

    public function __construct(private OrderService $orders) {}

    public function index()
    {
        return view('user.orders.index', [
            'orders' => Bookings::real()->with(self::WITH)->where('user_id', Auth::id())->latest('id')->paginate(10),
            'title' => __('Siparişlerim'),
        ]);
    }

    public function order(string $request_id)
    {
        $booking = Bookings::with(self::WITH)->where('request_id', $request_id)->where('user_id', Auth::id())->firstOrFail();

        return $this->detail($booking);
    }

    /** Üyeliksiz erişim: bağlantıdaki anahtar doğru değilse sipariş yokmuş gibi davranılır. */
    public function show(Request $request, Cart $cart, string $request_id, string $token)
    {
        $booking = $this->find($request_id, $token);
        $completed = session('order_completed') === $request_id;

        if (session('pending_order') === $request_id) {
            if ($booking->status === Bookings::INCOMPLETE) {
                session()->forget('pending_order');

                return redirect()->route('booking')->with('error_message', __('Ödeme tamamlanamadı').': '.($booking->payments->last()?->error ?: __('işlem onaylanmadı')).' '.__('Sepetiniz duruyor, tekrar deneyebilirsiniz.'));
            }

            if ($booking->status !== Bookings::AWAITING_PAYMENT) {
                session()->forget('pending_order');
                $cart->clear();
                $completed = true;
            }
        }

        return $completed ? $this->finalize($booking) : $this->detail($booking);
    }

    private function finalize(Bookings $booking)
    {
        return view('booking.finalize.index', ['booking' => $booking, 'title' => __('Siparişiniz Alındı')]);
    }

    private function detail(Bookings $booking)
    {
        $list = Auth::check() ? [__('Siparişlerim') => route('orders')] : [__('Sipariş Takip') => route('order.track')];

        return view('user.order_detail.index', [
            'booking' => $booking,
            'title' => __('Sipariş Detayı'),
            'breadcrumbs' => $this->breadcrumbs($list + [$booking->order_no => $booking->public_url]),
        ]);
    }

    public function invoice(string $request_id, string $token)
    {
        $invoice = $this->find($request_id, $token)->invoice;
        abort_unless($invoice?->state === 'issued', 404);

        return $invoice->response();
    }

    /** Sipariş sayfası açıkken kargo durumunu tazeler; değiştiyse sayfa yenilenir. */
    public function cargo(CargoTracker $tracker, string $request_id, string $token)
    {
        $booking = $this->find($request_id, $token);
        $tracker->refresh($booking);

        return ['stamp' => $booking->refresh()->stamp];
    }

    public function cancel(string $request_id, string $token)
    {
        $booking = $this->find($request_id, $token);
        $this->orders->cancel($booking, 'Müşteri');

        return redirect()->to($booking->public_url)->with('success_message', $booking->refresh()->paid_at
            ? __('Siparişiniz iptal edildi. Ödemeniz iade edilecek.')
            : __('Siparişiniz iptal edildi.'));
    }

    public function returnForm(string $request_id, string $token)
    {
        $booking = $this->find($request_id, $token);

        if (! $booking->canReturn()) {
            return redirect()->to($booking->public_url)->with('error_message', __('Bu sipariş için iade talebi oluşturulamaz.'));
        }

        return view('user.order_return.index', ['booking' => $booking, 'title' => __('İade Talebi')]);
    }

    public function returnStore(Request $request, string $request_id, string $token)
    {
        $booking = $this->find($request_id, $token);
        $input = $request->validate([
            'quantity' => 'required|array',
            'quantity.*' => 'nullable|integer|min:0',
            'reason' => ['required', Rule::in(config('store.return_reasons'))],
            'description' => 'nullable|string|max:1000',
        ]);

        $this->orders->requestReturn($booking, $input['quantity'], $input['reason'], $input['description'] ?? null);

        return redirect()->to($booking->public_url)->with('success_message', __('İade talebiniz alındı. Sonucu e-posta ile bildireceğiz.'));
    }

    public function trackForm()
    {
        return view('user.order_track.index', ['title' => __('Sipariş Takip')]);
    }

    public function track(Request $request)
    {
        $input = $request->validate(['order_no' => 'required|string|max:20', 'email' => 'required|email']);
        $booking = Bookings::real()->where('order_no', mb_strtoupper(trim($input['order_no']), 'UTF-8'))
            ->whereHas('contact', fn ($q) => $q->where('email', $input['email']))->first();

        return $booking
            ? redirect()->to($booking->public_url)
            : back()->withInput()->with('error_message', __('Bu bilgilerle eşleşen bir sipariş bulunamadı.'));
    }

    private function find(string $request_id, string $token): Bookings
    {
        $booking = Bookings::with(self::WITH)->where('request_id', $request_id)->first();
        abort_unless($booking && $booking->public_token && hash_equals($booking->public_token, $token), 404);

        return $booking;
    }
}
