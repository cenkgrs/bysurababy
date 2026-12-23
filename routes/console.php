<?php

use App\Models\Marketplaces;
use App\Services\Analytics;
use App\Services\Cargo\CargoTracker;
use App\Services\Invoices\InvoiceService;
use App\Services\Marketplaces\MarketplaceSync;
use App\Services\OrderService;
use App\Support\Installer;
use Illuminate\Support\Facades\Schedule;

if (Installer::installed()) {
    Schedule::call(fn () => app(OrderService::class)->expireStale(100))->everyFiveMinutes()->name('odeme-suresi');
    Schedule::call(fn () => app(CargoTracker::class)->refreshDue(100))->everyTenMinutes()->name('kargo-takip')->withoutOverlapping(30);
    Schedule::call(fn () => app(InvoiceService::class)->refreshDue(50))->everyMinute()->name('fatura')->withoutOverlapping(15);
    Schedule::call(fn () => app(MarketplaceSync::class)->refreshDue(200))->everyMinute()->name('pazaryeri')->withoutOverlapping(15);
    Schedule::call(fn () => Marketplaces::where('active', true)->get()->each(fn ($m) => app(MarketplaceSync::class)->resend($m)))->dailyAt('04:30')->name('pazaryeri-tam-esitleme');
    Schedule::call(fn () => app(Analytics::class)->prune())->daily()->name('analitik-temizlik');
}
