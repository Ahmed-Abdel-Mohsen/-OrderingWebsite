<?php

use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::get('checkout/stripe/success', [CheckoutController::class, 'stripeSuccess'])
            ->name('checkout.stripe.success');
        Route::get('checkout/stripe/cancel', [CheckoutController::class, 'stripeCancel'])
            ->name('checkout.stripe.cancel');
    });
