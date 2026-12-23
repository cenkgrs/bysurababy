<?php

use App\Http\Middleware\CheckAdmin;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackVisit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Ödeme dönüşleri başka siteden POST ile gelir ve oturum çerezi taşımaz. Oturum burada
            // başlatılırsa müşterinin girişi ve sepeti boş bir oturumla ezilir; bu yüzden "web" grubu kullanılmaz.
            Route::middleware('throttle:120,1,odeme-donus')->group(base_path('routes/payment.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(prepend: [EnsureInstalled::class]);
        $middleware->alias(['checkAdmin' => CheckAdmin::class, 'track' => TrackVisit::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route('orders'));

        // Cloudflare gibi bir vekil arkasında gerçek IP ve https bilgisinin okunması için .env'e TRUSTED_PROXIES yazılır.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sipariş kuralı ihlalleri hata sayfası yerine kullanıcıya mesaj olarak gösterilir.
        $exceptions->dontReport(DomainException::class);
        $exceptions->render(function (DomainException $e, Request $request) {
            return $request->expectsJson()
                ? response()->json(['status' => false, 'message' => $e->getMessage()], 422)
                : back()->withInput()->with('error_message', $e->getMessage());
        });
    })->create();
