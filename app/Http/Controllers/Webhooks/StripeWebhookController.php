<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function __invoke(Request $request): JsonResponse
    {
        try {
            $this->paymentService->processWebhook($request);
        } catch (\Throwable) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        return response()->json(['received' => true]);
    }
}
