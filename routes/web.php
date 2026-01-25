<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\StripeWebhookController;

// Route::get('/', function () {
//     return view('welcome');
// });

/**
 * Stripe Checkout (default Stripe UI)
 */
Route::get('/', [StripeController::class, 'index'])->name('home.index'); 
Route::post('stripe/checkout', [StripeController::class, 'createCheckoutSession'])
    ->name('stripe.checkout');

/**
 * Success / Cancel pages
 */
Route::get('stripe/success', function () {
    return 'Payment successful';
})->name('stripe.success');

Route::get('stripe/cancel', function () {
    return 'Payment cancelled';
})->name('stripe.cancel');

/**
 * Stripe Webhook
 */
Route::post('stripe/webhook', [StripeWebhookController::class, 'handle']);
