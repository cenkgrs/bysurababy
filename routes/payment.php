<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/odeme/iyzico/donus', [PaymentController::class, 'iyzicoCallback'])->name('payment.iyzico.callback');
Route::post('/odeme/iyzico/bildirim', [PaymentController::class, 'iyzicoWebhook'])->name('payment.iyzico.webhook');
