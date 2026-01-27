<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\StripeWebhookController;

Route::get('/', [StripeController::class, 'index'])->name('home.index'); 
Route::post('stripe/checkout', [StripeController::class, 'createCheckoutSession'])->name('stripe.checkout');

Route::get('stripe/success', function () {return 'Payment successful';})->name('stripe.success');
Route::get('stripe/cancel', function () {return 'Payment cancelled';})->name('stripe.cancel');

Route::post('stripe/webhook', [StripeWebhookController::class, 'handle'])->name('stripe.webhook')->withoutMiddleware(['auth', 'verified']);

