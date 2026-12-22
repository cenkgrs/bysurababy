<?php

namespace App\Http\Controllers;

use App\Models\Addresses;
use App\Services\Analytics;
use App\Services\Cart;
use App\Services\OrderService;
use App\Services\Payments\PaymentException;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private Cart $cart, private OrderService $orders, private PaymentManager $payments) {}

    public function form(Request $request, Analytics $analytics)
    {
        if ($redirect = $this->resumePendingPayment()) {
            return $redirect;
        }

        rescue(fn () => $this->orders->expireStale(2));

        if ($this->cart->isEmpty()) {
            return redirect()->route('cart');
        }

        $analytics->track($request, 'checkout');

        return view('booking.payment.index', [
            'lines' => $this->cart->lines(),
            'cart' => $this->cart,
            'gateways' => $this->payments->available($this->cart->total() + $this->cart->cargoPrice()),
            'addresses' => Auth::check() ? Addresses::where('user_id', Auth::id())->get() : collect(),
            'title' => __('Ödeme'),
            'breadcrumbs' => $this->breadcrumbs([__('Sepetim') => route('cart'), __('Ödeme') => route('booking')]),
        ]);
    }

    public function store(Request $request)
    {
        if ($redirect = $this->resumePendingPayment()) {
            return $redirect;
        }

        if ($this->cart->isEmpty()) {
            return redirect()->route('cart');
        }

        // Sepet, müşteri sayfadayken stok yüzünden değiştiyse önce yeni tutarı görmesi gerekir.
        if (session()->pull('cart_changed') || $request->input('cart_total') !== (string) $this->cart->total()) {
            return redirect()->route('booking')->withInput()->with('error_message', __('Sepetinizdeki fiyat veya stok bilgisi değişti. Lütfen tutarı kontrol edip tekrar onaylayın.'));
        }

        $available = $this->payments->available($this->cart->total() + $this->cart->cargoPrice());
        $data = $this->validated($request, array_keys($available));
        $booking = $this->orders->place($this->cart, $data, Auth::id(), (string) $request->ip());

        try {
            $url = $available[$data['payment_method']]->start($booking);
        } catch (PaymentException $e) {
            // Sepet durur; müşteri başka bir yöntem seçip yeniden deneyebilir.
            $this->orders->abandonFailedStart($booking);

            return redirect()->route('booking')->withInput()->with('error_message', $e->getMessage());
        }

        if ($url) {
            session()->put('pending_order', $booking->request_id);

            return redirect()->away($url);
        }

        $this->cart->clear();

        return redirect()->to($booking->public_url)->with('order_completed', $booking->request_id);
    }

    private function validated(Request $request, array $methods): array
    {
        $phone = ['required', 'string', 'regex:/^[\d\s()+\-]{10,20}$/'];
        $newAddress = ! $request->filled('address_id');
        $company = $request->input('is_company') === 'firm';
        $different = $request->boolean('billing_different');

        $input = $request->validate([
            'contact.name' => 'required|string|max:50',
            'contact.surname' => 'required|string|max:50',
            'contact.email' => 'required|email|max:150',
            'contact.phone' => $phone,

            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', Auth::id() ?? 0)],
            'address_name' => 'nullable|string|max:50',
            'name' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:50'],
            'surname' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:50'],
            'phone' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'regex:/^[\d\s()+\-]{10,20}$/'],
            'city' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:50'],
            'district' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:50'],
            'zip_no' => 'nullable|string|max:11',
            'address' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:500'],

            'billing.name' => [Rule::requiredIf($different), 'nullable', 'string', 'max:50'],
            'billing.surname' => [Rule::requiredIf($different), 'nullable', 'string', 'max:50'],
            'billing.city' => [Rule::requiredIf($different), 'nullable', 'string', 'max:50'],
            'billing.district' => [Rule::requiredIf($different), 'nullable', 'string', 'max:50'],
            'billing.address' => [Rule::requiredIf($different), 'nullable', 'string', 'max:500'],
            'billing.zip_no' => 'nullable|string|max:11',
            'billing.firm_name' => [Rule::requiredIf($company), 'nullable', 'string', 'max:150'],
            'billing.tax_authority' => [Rule::requiredIf($company), 'nullable', 'string', 'max:50'],
            'billing.tax_no' => [Rule::requiredIf($company), 'nullable', 'regex:/^\d{10,11}$/'],

            'payment_method' => ['required', Rule::in($methods)],
            'note' => 'nullable|string|max:500',
            'contract' => 'accepted',
        ], [
            'contract.accepted' => __('Devam etmek için sözleşmeyi onaylamanız gerekir.'),
            'payment_method.required' => __('Lütfen bir ödeme yöntemi seçin.'),
            'payment_method.in' => __('Seçtiğiniz ödeme yöntemi bu sipariş için kullanılamıyor.'),
        ]);

        $fields = ['name', 'surname', 'phone', 'city', 'district', 'zip_no', 'address'];

        if ($newAddress) {
            $shipping = array_intersect_key($input, array_flip($fields));
            if (Auth::check()) {
                $input['address_id'] = Addresses::create($shipping + ['user_id' => Auth::id(), 'address_name' => ($input['address_name'] ?? null) ?: __('Adresim')])->id;
            }
        } else {
            $shipping = Addresses::findOrFail($input['address_id'])->only($fields);
        }

        $source = $different ? $input['billing'] : $shipping;
        $billing = [
            'name' => $source['name'], 'surname' => $source['surname'], 'city' => $source['city'], 'district' => $source['district'],
            'address' => $source['address'], 'zip_no' => $source['zip_no'] ?? null, 'type' => $company ? 'company' : 'personal',
        ];
        if ($company) {
            $billing += ['firm_name' => $input['billing']['firm_name'], 'tax_authority' => $input['billing']['tax_authority'], 'tax_no' => $input['billing']['tax_no']];
        }

        return ['contact' => $input['contact'], 'shipping' => $shipping, 'billing' => $billing] + $input;
    }
}
