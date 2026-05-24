<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private CartService $cartService,
        private CheckoutService $checkoutService,
    ) {}

    public function createFromCart(
        User $user,
        int $addressId,
        ?Coupon $coupon,
        string $paymentMethod,
        ?string $notes
    ): Order {
        return DB::transaction(function () use ($user, $addressId, $coupon, $paymentMethod, $notes) {
            $this->checkoutService->validateCart($user);
            $summary = $this->checkoutService->buildSummary($user, $coupon);
            $cartItems = $this->cartService->getItems($user);

            $order = Order::create([
                'user_id' => $user->id,
                'address_id' => $addressId,
                'coupon_id' => $coupon?->id,
                'status' => OrderStatus::Pending,
                'subtotal' => $summary['subtotal'],
                'delivery_fee' => $summary['deliveryFee'],
                'discount' => $summary['discount'],
                'total' => $summary['total'],
                'payment_method' => $paymentMethod,
                'notes' => $notes,
            ]);

            foreach ($cartItems as $cartItem) {
                $order->orderItems()->create([
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->unit_price,
                ]);
            }

            if ($coupon) {
                DB::table('coupons')
                    ->where('id', $coupon->id)
                    ->increment('times_used');
            }

            $this->cartService->clearCart($user);

            return $order->load(['address', 'orderItems.product', 'coupon']);
        });
    }
}
