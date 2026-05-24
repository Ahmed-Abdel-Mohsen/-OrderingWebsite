<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private CartService $cartService) {}

    /**
     * @return array{subtotal: float, deliveryFee: float, discount: float, total: float}
     */
    public function buildSummary(User $user, ?Coupon $coupon = null): array
    {
        $subtotal = $this->cartService->getSubtotal($user);
        $deliveryFee = (float) config('ordering.delivery_fee');
        $discount = 0.0;

        if ($coupon) {
            $discount = app(CouponService::class)->calculateDiscount($coupon, $subtotal);
        }

        $total = max(0, $subtotal + $deliveryFee - $discount);

        return [
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'discount' => $discount,
            'total' => $total,
        ];
    }

    public function validateCart(User $user): void
    {
        if ($this->cartService->getItems($user)->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => __('Your cart is empty.'),
            ]);
        }
    }
}
