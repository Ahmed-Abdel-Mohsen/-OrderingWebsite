<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Stripe;

class PaymentService
{
    public function __construct(private PaymentGateway $gateway) {}

    public function initiatePayment(Order $order): string
    {
        if ($order->paymentTransactions()->pending()->exists()) {
            throw new \RuntimeException('A payment is already in progress for this order.');
        }

        $transaction = $order->paymentTransactions()->create([
            'provider' => config('payments.default_provider'),
            'provider_reference' => 'pending_'.uniqid(),
            'amount' => $order->total,
            'currency' => config('payments.currency'),
            'status' => 'pending',
        ]);

        $result = $this->gateway->createCheckoutSession($order, $transaction);

        $transaction->update([
            'provider_reference' => $result->providerReference,
        ]);

        Log::channel('payments')->info('Payment initiated', [
            'order_id' => $order->id,
            'transaction_id' => $transaction->id,
            'provider_reference' => $result->providerReference,
        ]);

        return $result->redirectUrl;
    }

    public function confirmPayment(string $sessionId, ?int $userId = null): Order
    {
        Stripe::setApiKey(config('payments.stripe.secret'));
        $session = Session::retrieve($sessionId);

        $transaction = PaymentTransaction::query()
            ->where('provider_reference', $session->id)
            ->firstOrFail();

        if ($userId !== null && $transaction->order->user_id !== $userId) {
            abort(403);
        }

        if ($session->payment_status === 'paid') {
            $this->markTransactionSucceeded($transaction, $session->toArray());
        } elseif ($session->payment_status === 'unpaid') {
            $this->markTransactionFailed($transaction, $session->toArray());
        }

        return $transaction->order->fresh(['paymentTransactions', 'address', 'orderItems.product']);
    }

    public function processWebhook(Request $request): void
    {
        try {
            $result = $this->gateway->handleWebhook($request);
        } catch (SignatureVerificationException) {
            abort(400, 'Invalid signature');
        }

        if (! $result->processed || ! $result->providerReference) {
            Log::channel('payments')->info('Webhook ignored', [
                'event_id' => $result->providerEventId,
            ]);

            return;
        }

        $transaction = PaymentTransaction::query()
            ->where('provider_reference', $result->providerReference)
            ->first();

        if (! $transaction) {
            Log::channel('payments')->warning('Webhook transaction not found', [
                'provider_reference' => $result->providerReference,
            ]);

            return;
        }

        if ($result->providerEventId && $transaction->provider_event_id === $result->providerEventId) {
            Log::channel('payments')->info('Duplicate webhook skipped', [
                'event_id' => $result->providerEventId,
            ]);

            return;
        }

        if ($result->status === 'succeeded') {
            $this->markTransactionSucceeded($transaction, [], $result->providerEventId);
        } elseif ($result->status === 'failed') {
            $this->markTransactionFailed($transaction, [], $result->providerEventId);
        }
    }

    private function markTransactionSucceeded(PaymentTransaction $transaction, array $metadata = [], ?string $eventId = null): void
    {
        if ($transaction->status === 'succeeded') {
            return;
        }

        DB::transaction(function () use ($transaction, $metadata, $eventId) {
            $transaction->update([
                'status' => 'succeeded',
                'provider_event_id' => $eventId ?? $transaction->provider_event_id,
                'metadata' => array_merge($transaction->metadata ?? [], $metadata),
                'completed_at' => now(),
            ]);

            $transaction->order->update([
                'payment_status' => PaymentStatus::Paid,
            ]);
        });

        Log::channel('payments')->info('Payment succeeded', [
            'order_id' => $transaction->order_id,
            'transaction_id' => $transaction->id,
        ]);
    }

    private function markTransactionFailed(PaymentTransaction $transaction, array $metadata = [], ?string $eventId = null): void
    {
        if (in_array($transaction->status, ['succeeded', 'failed'], true)) {
            return;
        }

        DB::transaction(function () use ($transaction, $metadata, $eventId) {
            $transaction->update([
                'status' => 'failed',
                'provider_event_id' => $eventId ?? $transaction->provider_event_id,
                'metadata' => array_merge($transaction->metadata ?? [], $metadata),
                'completed_at' => now(),
            ]);

            $transaction->order->update([
                'payment_status' => PaymentStatus::Failed,
            ]);
        });

        Log::channel('payments')->info('Payment failed', [
            'order_id' => $transaction->order_id,
            'transaction_id' => $transaction->id,
        ]);
    }
}
