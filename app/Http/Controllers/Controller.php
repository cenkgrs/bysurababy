<?php

namespace App\Http\Controllers;

use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /** Sayfa üstündeki "Ana Sayfa > ..." yolu. @param array<string,string> $items başlık => adres */
    protected function breadcrumbs(array $items): array
    {
        $crumbs = [['title' => __('Ana Sayfa'), 'route' => route('index')]];

        foreach ($items as $title => $route) {
            $crumbs[] = ['title' => $title, 'route' => $route];
        }

        return $crumbs;
    }

    /** Yarım kalmış kart ödemesi varsa sonuçlandırır; ödenmişse müşteriyi siparişine götürür. */
    protected function resumePendingPayment(): ?RedirectResponse
    {
        $requestId = session()->pull('pending_order');
        $paid = $requestId ? app(OrderService::class)->closePending($requestId) : null;

        if (! $paid) {
            return null;
        }

        app(Cart::class)->clear();

        return redirect()->to($paid->public_url)->with('order_completed', $paid->request_id);
    }
}
