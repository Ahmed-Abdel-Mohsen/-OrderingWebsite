<?php

namespace App\Contracts;

use App\DataTransferObjects\Payments\PaymentSessionResult;
use App\DataTransferObjects\Payments\RefundResult;
use App\DataTransferObjects\Payments\WebhookResult;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function createCheckoutSession(Order $order, PaymentTransaction $transaction): PaymentSessionResult;

    public function handleWebhook(Request $request): WebhookResult;

    public function refund(PaymentTransaction $transaction): RefundResult;
}
