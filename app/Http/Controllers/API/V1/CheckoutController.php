<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\PlaceOrderRequest;
use App\Http\Resources\V1\OrderResource;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private PaymentService $paymentService,
        private CouponService $couponService,
    ) {}

    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $coupon = null;

        if ($request->filled('coupon_code')) {
            $coupon = $this->couponService->validate($request->input('coupon_code'));
        }

        $order = $this->orderService->createFromCart(
            $request->user(),
            (int) $request->validated('address_id'),
            $coupon,
            $request->validated('payment_method'),
            $request->validated('notes'),
        );

        if ($request->validated('payment_method') === 'stripe') {
            $checkoutUrl = $this->paymentService->initiatePayment($order);
            $order->load(['address', 'orderItems.product', 'statusHistories.changedBy']);
            $transaction = $order->latestPaymentTransaction;

            return response()->json([
                'data' => [
                    'order' => new OrderResource($order),
                    'payment' => [
                        'checkout_url' => $checkoutUrl,
                        'transaction_id' => $transaction->id,
                    ],
                ],
            ], 201);
        }

        return (new OrderResource($order))->response()->setStatusCode(201);
    }
}
