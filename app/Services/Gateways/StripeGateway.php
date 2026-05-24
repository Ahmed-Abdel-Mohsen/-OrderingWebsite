<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGateway;
use App\DataTransferObjects\Payments\PaymentSessionResult;
use App\DataTransferObjects\Payments\RefundResult;
use App\DataTransferObjects\Payments\WebhookResult;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Refund;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeGateway implements PaymentGateway
{
    public function __construct()
    {
        Stripe::setApiKey(config('payments.stripe.secret'));
    }

    public function createCheckoutSession(Order $order, PaymentTransaction $transaction): PaymentSessionResult
    {
        $session = Session::create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => config('payments.currency'),
                    'product_data' => [
                        'name' => __('Order #:id', ['id' => $order->id]),
                    ],
                    'unit_amount' => (int) round((float) $order->total * 100),
                ],
                'quantity' => 1,
            ]],
            'client_reference_id' => (string) $order->id,
            'metadata' => [
                'order_id' => (string) $order->id,
                'transaction_id' => (string) $transaction->id,
            ],
            'success_url' => route('customer.checkout.stripe.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('customer.checkout.stripe.cancel').'?order_id='.$order->id,
        ]);

        return new PaymentSessionResult(
            redirectUrl: $session->url,
            providerReference: $session->id,
        );
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature', '');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                config('payments.stripe.webhook_secret')
            );
        } catch (SignatureVerificationException $e) {
            Log::channel('payments')->warning('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        $type = $event->type;
        $object = $event->data->object;

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            return new WebhookResult(
                processed: true,
                providerEventId: $event->id,
                providerReference: $object->id,
                status: 'succeeded',
            );
        }

        if (in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
            return new WebhookResult(
                processed: true,
                providerEventId: $event->id,
                providerReference: $object->id,
                status: 'failed',
            );
        }

        return new WebhookResult(processed: false, providerEventId: $event->id);
    }

    public function refund(PaymentTransaction $transaction): RefundResult
    {
        try {
            Refund::create([
                'payment_intent' => $transaction->metadata['payment_intent'] ?? null,
            ]);

            return new RefundResult(success: true);
        } catch (\Throwable $e) {
            return new RefundResult(success: false, message: $e->getMessage());
        }
    }
}
