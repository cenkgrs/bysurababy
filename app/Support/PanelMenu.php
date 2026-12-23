<?php

namespace App\Support;

use App\Models\Bookings;
use App\Models\Invoices;
use App\Models\Messages;
use App\Models\Refunds;
use App\Models\ReturnRequests;
use App\Models\Reviews;

/** Panelin sol menüsü. Satır: [ad, simge, adres, etkin rota adları, bekleyen iş sayısı]. */
class PanelMenu
{
    public static function items(): array
    {
        return [
            '' => [
                ['Özet', 'mdi-view-dashboard-outline', route('admin.index'), 'admin.index', 0],
                ['Analitik', 'mdi-chart-line', route('admin.analytics'), 'admin.analytics', 0],
            ],
            'Satış' => [
                ['Siparişler', 'mdi-cart-outline', route('admin.reports.sales'), 'admin.reports.*', Bookings::where('status', Bookings::RECEIVED)->count()],
                ['İadeler', 'mdi-keyboard-return', route('admin.returns'), 'admin.returns',
                    ReturnRequests::whereIn('status', ['waiting', 'approved'])->count() + Refunds::whereIn('status', ['manual', 'failed', 'processing'])->count()],
                ['Faturalar', 'mdi-receipt', route('admin.invoices'), 'admin.invoices*', Invoices::problems()->count()],
                ['Pazaryerleri', 'mdi-storefront-outline', route('admin.marketplaces'), 'admin.marketplaces*', 0],
                ['Kargo Firmaları', 'mdi-truck-outline', route('admin.carriers'), 'admin.carriers', 0],
            ],
            'Katalog' => [
                ['Ürünler', 'mdi-package-variant-closed', route('admin.products'), 'admin.products*', 0],
                ['Kategoriler', 'mdi-shape-outline', route('admin.mainCategories'), ['admin.mainCategories', 'admin.subCategories'], 0],
            ],
            'İçerik' => [
                ['Bannerlar', 'mdi-image-multiple-outline', route('admin.banners'), 'admin.banners', 0],
                ['Blog', 'mdi-text-box-multiple', route('admin.blogs'), 'admin.blogs*', 0],
                ['Sayfalar', 'mdi-file-document-outline', route('admin.seo.texts'), 'admin.seo.*', 0],
            ],
            'Müşteriler' => [
                ['Üyeler', 'mdi-account-outline', route('admin.users'), 'admin.users', 0],
                ['Değerlendirmeler', 'mdi-star-outline', route('admin.reviews'), 'admin.reviews', Reviews::where('st_waiting', 1)->count()],
                ['Mesajlar', 'mdi-email-outline', route('admin.messages'), 'admin.messages', Messages::whereNull('read_at')->count()],
            ],
            'Yönetim' => [
                ['Ayarlar', 'mdi-cog-outline', route('admin.settings', array_key_first(config('store.groups'))), ['admin.settings', 'admin.panelUsers'], 0],
            ],
        ];
    }
}
