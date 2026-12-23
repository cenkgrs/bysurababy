<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refunds;
use App\Models\ReturnRequests;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReturnsController extends Controller
{
    public function index()
    {
        return view('admin.returns.index', [
            'returns' => ReturnRequests::with('items.item', 'booking.contact', 'booking.marketplace')->orderByRaw("CASE status WHEN 'waiting' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")->latest('id')->paginate(20),
            'refunds' => Refunds::whereIn('status', ['manual', 'failed', 'processing'])->latest('id')->get(),
        ]);
    }

    public function operate(Request $request, OrderService $orders, int $id)
    {
        $return = ReturnRequests::findOrFail($id);
        $actor = Auth::guard('admin')->user()->name;

        if ($return->marketplace_claim) {
            abort_unless($request->input('operation') === 'complete', 422);
            app(MarketplaceSync::class)->completeReturn($return, $request->boolean('restock'), $actor);

            return back()->with('success_message', 'İade onaylandı, parayı müşteriye pazaryeri gönderir');
        }

        switch ($request->input('operation')) {
            case 'approve':
                $orders->approveReturn($return, $request->validate(['admin_note' => 'nullable|string|max:1000'])['admin_note'] ?? null, $actor);

                return back()->with('success_message', 'Talep onaylandı, müşteriye iade talimatı gönderildi');
            case 'reject':
                $orders->rejectReturn($return, $request->validate(['admin_note' => 'required|string|max:1000'], ['admin_note.required' => 'Reddetme nedenini yazın.'])['admin_note'], $actor);

                return back()->with('success_message', 'Talep reddedildi');
            case 'complete':
                $refund = $orders->completeReturn($return, $request->boolean('refund_cargo'), $request->boolean('restock'), $actor);

                return back()->with($refund->status === 'failed' ? 'error_message' : 'success_message', match ($refund->status) {
                    'done' => 'İade tamamlandı, '.money($refund->amount).' ₺ müşteriye iade edildi',
                    'manual' => 'İade tamamlandı. '.money($refund->amount).' ₺ tutarı müşteriye havale ile göndermeniz gerekiyor',
                    default => 'Ürün iadesi alındı ama para iadesi gönderilemedi: '.$refund->note,
                });
        }

        abort(422);
    }
}
